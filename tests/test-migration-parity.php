<?php
/**
 * The migration of the old screen against the one of wedocs/v1.
 *
 * @package WeDocs
 */

require_once __DIR__ . '/support/fake-betterdocs.php';

/**
 * The same BetterDocs site, migrated by each, ends the same.
 */
class WeDocs_Migration_Parity_Test extends WeDocs_Ajax_TestCase {

	/**
	 * BetterDocs with 12 categories (the old code took ten at a time) and an article in each.
	 *
	 * The IDs are high: from its second request on, the old code leaves an
	 * article behind whose ID is lower than the number of articles it moved.
	 * test_an_article_with_a_low_id_is_not_left_behind() has that case.
	 */
	public function set_up() {
		parent::set_up();

		register_taxonomy( 'doc_category', 'docs' );
		update_option( 'active_plugins', [ str_repeat( '../', substr_count( WP_PLUGIN_DIR, '/' ) ) . ltrim( __DIR__ . '/support/fake-betterdocs.php', '/' ) ] );

		for ( $i = 10; $i < 22; $i++ ) {
			$term = wp_insert_term( "Category $i", 'doc_category' )['term_id'];
			update_term_meta( $term, 'doc_category_order', $i );
			update_term_meta( $term, '_docs_order', $this->make_doc( "ARTICLE$i", 'publish', 0, [ 'import_id' => 700000 + $i ] ) );
		}

		// The reboot of the parent as an admin-ajax request leaves REST out.
		wedocs_get_container()->get( WeDevs\WeDocs\REST\Manager::class )->register_hooks();
		$GLOBALS['wp_rest_server'] = null;

		$this->act_as( 'administrator' );
	}

	/**
	 * Take the taxonomy away again.
	 */
	public function tear_down() {
		unregister_taxonomy( 'doc_category' );

		parent::tear_down();
	}

	/**
	 * Run a migration with the requests of the old screen or of the new one.
	 *
	 * @param bool $old Whether to use the old ones.
	 *
	 * @return array Whether it was offered before and after, and what is stored.
	 */
	private function migrate( $old ) {
		$nonce   = [ 'nonce' => $this->nonce( 'wedocs-migration' ) ];
		$offered = function () use ( $old, $nonce ) {
			return $old
				? true === $this->ajax( 'wedocs_check_need_betterdocs_migration', $nonce )['json']['success']
				: 'ready' === $this->rest( 'GET', '/wedocs/v1/migration' )->get_data()['status'];
		};
		$before  = $offered();
		$answer  = [ 'title' => 'Help' ];

		if ( $old ) {
			do {
				$answer = $this->ajax( 'wedocs_migrate_betterdocs_to_wedocs', $nonce + [ 'parentTitle' => 'Help', 'migratedDocLength' => $answer['migrated_length'] ?? 0 ] )['json']['data'];
			} while ( $answer['progress'] < 100 );
		} else {
			$this->assertSame( 200, $this->rest( 'POST', '/wedocs/v1/migration', $answer )->get_status() );

			do {
				$answer = $this->rest( 'POST', '/wedocs/v1/migration/step' )->get_data();
			} while ( 'running' === $answer['status'] );
		}

		$tree = [];

		foreach ( get_posts( [ 'post_type' => 'docs', 'post_status' => 'any', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ] ) as $post ) {
			$tree[ $post->post_title ] = [ $post->post_parent ? get_post( $post->post_parent )->post_title : '', $post->post_status, $post->post_content, (int) $post->post_author ];
		}

		return [
			'offered'  => [ $before ],
			'tree'     => $tree,
			'state'    => get_option( 'wedocs_need_migration' ),
			'reset'    => (bool) get_option( 'wedocs_need_reset_documentation_page' ),
			'sections' => count( get_option( 'wedocs_migrated_categories' ) ),
			// The old code lists an article again with each request.
			'articles' => count( array_unique( get_option( 'wedocs_migrated_article_ids' ) ) ),
		];
	}

	public function test_both_end_the_same() {
		global $wpdb;

		$wpdb->query( 'SAVEPOINT before_migration' );
		$old = $this->migrate( true );
		$wpdb->query( 'ROLLBACK TO SAVEPOINT before_migration' );
		wp_cache_flush();
		$new = $this->migrate( false );

		$this->assertSame( [ '', 'publish', '', get_current_user_id() ], $old['tree']['Help'] );
		$this->assertSame( 'Category 15', $old['tree']['ARTICLE15 title'][0] );
		$this->assertSame( [ 25, 12, 12, 'done' ], [ count( $old['tree'] ), $old['sections'], $old['articles'], $old['state'] ] );
		$this->assertSame( $old, $new );
	}
}
