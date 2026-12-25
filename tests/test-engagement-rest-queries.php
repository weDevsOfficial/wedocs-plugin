<?php
/**
 * How many database queries the feedback, search and analytics routes of
 * wedocs/v1 run.
 *
 * @package WeDocs
 */

use WeDevs\WeDocs\REST\Manager;

/**
 * On a site with 200 docs, some of them unpublished: no route runs a query per row.
 */
class WeDocs_Engagement_Rest_Queries_Test extends WeDocs_Ajax_TestCase {

	/**
	 * 10 docs with 4 sections each, and 150 articles in them. Two docs are not published.
	 */
	public function set_up() {
		parent::set_up();

		$GLOBALS['wp_rest_server'] = null;
		wedocs_get_container()->get( Manager::class )->register_hooks();
		rest_get_server();

		for ( $root = 0; $root < 10; $root++ ) {
			$this->add_root( "R$root", [ 8 => 'draft', 9 => 'private' ][ $root ] ?? 'publish' );
		}

		$this->assertCount( 200, get_posts( [ 'post_type' => 'docs', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ] ) );
	}

	/**
	 * Drop the REST server of the test.
	 */
	public function tear_down() {
		$GLOBALS['wp_rest_server'] = null;

		parent::tear_down();
	}

	/**
	 * Create one root doc with 4 sections and 15 articles, each with votes and views.
	 *
	 * @param string $name   Fixture name.
	 * @param string $status Status of the root doc.
	 */
	private function add_root( $name, $status = 'publish' ) {
		$ids = [ $this->make_doc( $name, $status ) ];

		for ( $s = 0; $s < 4; $s++ ) {
			$ids[] = $this->make_doc( "{$name}_S$s", 'publish', $ids[0], [ 'menu_order' => $s ] );
		}

		for ( $a = 0; $a < 15; $a++ ) {
			$ids[] = $this->make_doc( "{$name}_A$a", 'publish', $ids[ 1 + $a % 4 ], [ 'menu_order' => $a ] );
		}

		foreach ( $ids as $index => $id ) {
			update_post_meta( $id, 'positive', $index + 1 );
			update_post_meta( $id, 'negative', 1 );
			update_post_meta( $id, 'wedocs_views', $index + 1 );
		}
	}

	/**
	 * Queries of one request, starting with an empty cache as a new page load does.
	 *
	 * @param array $request Method, route and parameters, or 'ajax', action, fields and nonce action.
	 *
	 * @return int
	 */
	private function queries( $request ) {
		global $wpdb;

		// Every request opens its rate limit, so that the first of two pays no more than the second.
		$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '%wedocs\\_rl\\_%'" );
		wp_cache_flush();
		wp_set_current_user( get_current_user_id() );
		wp_load_alloptions();
		// Autoloaded on every site but the one of the tests, which does not have it.
		get_option( 'permalink_structure' );

		if ( 'ajax' !== $request[0] ) {
			$before   = $wpdb->num_queries;
			$response = $this->rest( ...$request );

			$this->assertSame( 200, $response->get_status(), $request[1] );

			return $wpdb->num_queries - $before;
		}

		list( , $action, $fields, $nonce ) = $request;

		$before = 0;
		$hook   = ( is_user_logged_in() ? 'wp_ajax_' : 'wp_ajax_nopriv_' ) . $action;
		$start  = static function () use ( &$before, $wpdb ) {
			$before = $wpdb->num_queries;
		};
		$nonce  = $this->nonce( $nonce );

		// Not what admin-ajax.php does before every action.
		add_action( $hook, $start, -1000 );
		$result = $this->ajax( $action, $fields + [ 'nonce' => $nonce, '_ajax_nonce' => $nonce ] );
		remove_action( $hook, $start, -1000 );

		$this->assertTrue( $result['json']['success'], $action );

		return $wpdb->num_queries - $before;
	}

	/**
	 * A read runs the same queries whatever the number of docs it lists. Two
	 * more are fine: a page of results that ends inside a doc loads the section
	 * and the doc above its articles, a query for each level.
	 */
	public function test_a_read_does_not_run_a_query_per_doc() {
		$this->act_as( 'editor' );

		$requests = [
			'search'       => [ 'GET', '/wedocs/v1/search', [ 'query' => 'title', 'per_page' => 100 ] ],
			'quick'        => [ 'GET', '/wedocs/v1/search/quick', [ 'query' => 'title', 'per_page' => 100 ] ],
			'modal'        => [ 'GET', '/wedocs/v1/search/modal' ],
			'most helpful' => [ 'GET', '/wedocs/v1/feedback/most-helpful' ],
			'analytics'    => [ 'GET', '/wedocs/v1/analytics' ],
		];
		$before   = [];

		foreach ( $requests as $name => $request ) {
			$before[ $name ] = $this->queries( $request );
		}

		$this->add_root( 'MORE' );
		$this->add_root( 'MORE_D', 'draft' );
		$this->add_root( 'MORE_P', 'private' );

		foreach ( $requests as $name => $request ) {
			$this->assertLessThanOrEqual( $before[ $name ] + 2, $this->queries( $request ), $name );
		}
	}
}
