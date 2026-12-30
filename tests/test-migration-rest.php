<?php
/**
 * Bringing docs over from BetterDocs: wedocs/v1/migration.
 *
 * @package WeDocs
 */

require_once __DIR__ . '/support/fake-betterdocs.php';

/**
 * On a site with a stand-in for BetterDocs and its data as that plugin stores it.
 */
class WeDocs_Migration_Rest_Test extends WeDocs_Security_TestCase {

	const ROUTE = '/wedocs/v1/migration';

	/**
	 * BetterDocs runs, and its categories are in an order that is not theirs by name or ID.
	 */
	public function set_up() {
		parent::set_up();

		register_taxonomy( 'doc_category', 'docs', [ 'hierarchical' => true ] );
		add_action( 'save_post_docs', [ new WPDeveloper\BetterDocs\Plugin(), 'save_docs' ] );
		$this->activate_source( true );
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
	 * Turn the stand-in on or off.
	 *
	 * @param bool $active Whether it runs.
	 *
	 * @return void
	 */
	private function activate_source( $active ) {
		// Relative to the plugins folder of the test site, where nothing is written.
		$file = str_repeat( '../', substr_count( WP_PLUGIN_DIR, '/' ) ) . ltrim( __DIR__ . '/support/fake-betterdocs.php', '/' );

		update_option( 'active_plugins', $active ? [ $file ] : [] );
	}

	/**
	 * Create a category with articles, as BetterDocs stores them.
	 *
	 * @param string $name     Name.
	 * @param int    $order    Position.
	 * @param int    $articles Number of articles.
	 * @param array  $args     Arguments of the term.
	 *
	 * @return int Term ID.
	 */
	private function make_category( $name, $order, $articles, $args = [] ) {
		$id  = wp_insert_term( $name, 'doc_category', $args )['term_id'];
		$ids = [];

		for ( $i = 0; $i < $articles; $i++ ) {
			$post = $this->make_doc( "$name $i", 'publish', 0, [ 'post_content' => "<p>$name $i</p><iframe src=\"https://video.test/\"></iframe>" ] );
			wp_set_object_terms( $post, $id, 'doc_category' );
			update_post_meta( $post, '_betterdocs_est_reading_text', '3 min' );
			$ids[] = $post;
		}

		// Not by ID, so the order has to come from here.
		update_term_meta( $id, '_docs_order', implode( ',', array_reverse( $ids ) ) );
		update_term_meta( $id, 'doc_category_order', $order );

		return $id;
	}

	/**
	 * Everything BetterDocs stores: its terms, what they hold, their meta, and
	 * the articles with their meta, but for the place of an article in the tree.
	 *
	 * @param int[] $articles Post IDs.
	 *
	 * @return array
	 */
	private function source_data( $articles ) {
		global $wpdb;

		$ids = implode( ',', $articles );

		return [
			$wpdb->get_results( "SELECT * FROM {$wpdb->terms} ORDER BY term_id", ARRAY_A ),
			$wpdb->get_results( "SELECT * FROM {$wpdb->term_taxonomy} ORDER BY term_taxonomy_id", ARRAY_A ),
			$wpdb->get_results( "SELECT * FROM {$wpdb->termmeta} ORDER BY meta_id", ARRAY_A ),
			$wpdb->get_results( "SELECT * FROM {$wpdb->term_relationships} ORDER BY object_id, term_taxonomy_id", ARRAY_A ),
			$wpdb->get_results( "SELECT ID, post_title, post_content, post_excerpt, post_status, post_name, post_author, post_date, comment_status FROM {$wpdb->posts} WHERE ID IN ($ids) ORDER BY ID", ARRAY_A ),
			$wpdb->get_results( "SELECT * FROM {$wpdb->postmeta} WHERE post_id IN ($ids) ORDER BY meta_id", ARRAY_A ),
		];
	}

	/**
	 * Post IDs of every doc there is.
	 *
	 * @return int[]
	 */
	private function docs() {
		return get_posts( [ 'post_type' => 'docs', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ] );
	}

	/**
	 * Ask for steps until the migration ends.
	 *
	 * @return array[] The answer of each.
	 */
	private function run_to_the_end() {
		$answers = [];

		do {
			$response = $this->rest( 'POST', self::ROUTE . '/step' );
			$this->assertSame( 200, $response->get_status(), wp_json_encode( $response->get_data() ) );
			$answers[] = $response->get_data();
			$this->assertLessThan( 50, count( $answers ), 'The migration does not end.' );
		} while ( 'running' === end( $answers )['status'] );

		return $answers;
	}

	/**
	 * The titles of the tree the migration made.
	 *
	 * @return array Section => articles, both in the order of the site.
	 */
	private function tree() {
		$children = static function ( $id ) {
			return get_posts( [ 'post_type' => 'docs', 'post_parent' => $id, 'post_status' => 'any', 'numberposts' => -1, 'orderby' => 'menu_order', 'order' => 'ASC' ] );
		};
		$tree     = [];

		foreach ( $children( get_option( 'wedocs_migrated_default_parent_doc' ) ) as $section ) {
			$tree[ $section->post_title ] = wp_list_pluck( $children( $section->ID ), 'post_title' );
		}

		return $tree;
	}

	/**
	 * Who may look, start and go on.
	 */
	public function test_administrators_only() {
		$this->make_category( 'SECRET', 1, 1 );
		$before = $this->docs();

		foreach ( [ 'guest', 'subscriber', 'author', 'editor' ] as $role ) {
			$this->act_as( $role );

			foreach ( [ [ 'GET', '' ], [ 'POST', '' ], [ 'POST', '/step' ] ] as list( $method, $path ) ) {
				$response = $this->rest( $method, self::ROUTE . $path );
				$this->assertRestRefused( $response, 'wedocs_permission_failure' );
				$this->assertStringNotContainsString( 'SECRET', wp_json_encode( $response->get_data() ) );
			}
		}

		$this->assertSame( $before, $this->docs() );
		$this->assertFalse( get_option( 'wedocs_migration_run' ) );
	}

	/**
	 * The filter that shows somebody else the menu entry does not open the route.
	 */
	public function test_the_filter_of_the_menu_opens_nothing() {
		add_filter( 'wedocs_migration_management_capabilities', static function () { return 'read'; } ); // phpcs:ignore
		$this->act_as( 'editor' );

		$this->assertRestRefused( $this->rest( 'POST', self::ROUTE ), 'wedocs_permission_failure' );
	}

	public function test_what_it_says_without_the_other_plugin_or_its_docs() {
		$this->assertSame( 'empty', $this->rest( 'GET', self::ROUTE )->get_data()['status'] );
		$this->make_category( 'A', 1, 1 );
		$this->assertSame( 'ready', $this->rest( 'GET', self::ROUTE )->get_data()['status'] );
		$this->activate_source( false );
		$this->assertSame( 'unavailable', $this->rest( 'GET', self::ROUTE )->get_data()['status'] );

		foreach ( [ '', '/step' ] as $path ) {
			$this->assertSame( 409, $this->rest( 'POST', self::ROUTE . $path )->get_status() );
		}
	}

	/**
	 * From the first look to the end.
	 */
	public function test_a_whole_migration() {
		$this->make_category( 'Zebra & co', 1, 25 );
		$this->make_category( 'Apple', 2, 3, [ 'parent' => $this->make_category( 'Middle', 3, 0 ) ] );
		$articles = array_values( $this->docs );
		$source   = $this->source_data( $articles );

		$ready = $this->rest( 'GET', self::ROUTE )->get_data();
		$this->assertSame(
			[
				'status'     => 'ready',
				'source'     => 'BetterDocs',
				'categories' => [
					[ 'title' => 'Zebra & co', 'articles' => 25 ],
					[ 'title' => 'Apple', 'articles' => 3 ],
					[ 'title' => 'Middle', 'articles' => 0 ],
				],
				'done'       => 0,
				'total'      => 31,
				'parent'     => '',
			],
			$ready
		);
		$this->assertCount( 28, $this->docs(), 'Looking changes nothing.' );

		$started = $this->rest( 'POST', self::ROUTE, [ 'title' => 'My "help" \ docs <b>x</b>' ] )->get_data();
		$this->assertSame( [ 'running', 0, 31, 'My "help" \ docs x' ], [ $started['status'], $started['done'], $started['total'], $started['parent'] ] );

		$answers = $this->run_to_the_end();
		$this->assertSame( [ 20, 31 ], wp_list_pluck( $answers, 'done' ) );
		$this->assertSame( [ 'running', 'done' ], wp_list_pluck( $answers, 'status' ) );

		$expected = [ 'Zebra & co' => [], 'Apple' => [ 'Apple 2 title', 'Apple 1 title', 'Apple 0 title' ], 'Middle' => [] ];
		for ( $i = 24; $i >= 0; $i-- ) {
			$expected['Zebra & co'][] = "Zebra & co $i title";
		}
		$this->assertSame( $expected, $this->tree() );
		$this->assertCount( 28 + 3 + 1, $this->docs(), 'Nothing is copied.' );

		// Eval 3: no data of the other plugin is changed. New sections add rows of their own.
		$this->assertSame( $source, $this->source_data( $articles ) );

		// The flags the old code reads.
		$this->assertSame( 'done', get_option( 'wedocs_need_migration' ) );
		$this->assertNotEmpty( get_option( 'wedocs_need_reset_documentation_page' ) );

		// The next request makes the addresses again, once.
		$this->assertSame( 11, has_action( 'after_setup_theme', [ wedocs()->migrate, 'reset_documentation_page' ] ) );
		wedocs()->migrate->reset_documentation_page();
		$this->assertFalse( get_option( 'wedocs_need_reset_documentation_page' ) );
		$this->assertFalse( get_option( 'wedocs_migration_run' ) );

		foreach ( [ '', '/step' ] as $path ) {
			$this->assertSame( 409, $this->rest( 'POST', self::ROUTE . $path )->get_status(), 'It is over.' );
		}
		$this->assertCount( 32, $this->docs() );
	}

	/**
	 * A reload, another window and a double click.
	 */
	public function test_a_second_start_is_refused_and_a_reload_finds_it_running() {
		$this->make_category( 'A', 1, 30 );
		$this->assertSame( 200, $this->rest( 'POST', self::ROUTE, [ 'title' => 'First' ] )->get_status() );
		$this->rest( 'POST', self::ROUTE . '/step' );
		$docs = $this->docs();

		$second = $this->rest_result( $this->rest( 'POST', self::ROUTE, [ 'title' => 'Second' ] ) );
		$this->assertSame( [ 409, 'wedocs_migration_running' ], [ $second['status'], $second['code'] ] );
		$this->assertSame( $docs, $this->docs() );

		$found = $this->rest( 'GET', self::ROUTE )->get_data();
		$this->assertSame( [ 'running', 20, 31, 'First' ], [ $found['status'], $found['done'], $found['total'], $found['parent'] ] );

		$this->run_to_the_end();
		$this->assertCount( 30, $this->tree()['A'] );
	}

	/**
	 * PHP was stopped after a section was made and before its articles moved.
	 */
	public function test_it_goes_on_after_a_step_that_was_cut_off() {
		$this->make_category( 'A', 1, 3 );
		$this->make_category( 'B', 2, 2 );
		$this->rest( 'POST', self::ROUTE );

		$moved = 0;
		$stop  = static function ( $data ) use ( &$moved ) {
			if ( $data['post_parent'] && ++$moved > 2 ) {
				throw new RuntimeException( 'cut off' );
			}

			return $data;
		};
		add_filter( 'wp_insert_post_data', $stop );

		try {
			$this->rest( 'POST', self::ROUTE . '/step' );
			$this->fail( 'The step was not cut off.' );
		} catch ( RuntimeException $e ) {
			remove_filter( 'wp_insert_post_data', $stop );
		}

		$this->run_to_the_end();
		$this->assertSame( [ 'A' => [ 'A 2 title', 'A 1 title', 'A 0 title' ], 'B' => [ 'B 1 title', 'B 0 title' ] ], $this->tree() );
	}

	public function test_an_article_that_cannot_be_saved_is_named_and_the_run_can_go_on() {
		$this->make_category( 'A', 1, 2 );
		$this->rest( 'POST', self::ROUTE );

		$refuse = function ( $refuse, $post ) {
			return 'A 1 title' === $post['post_title'] || $refuse;
		};
		add_filter( 'wp_insert_post_empty_content', $refuse, 10, 2 );

		$result = $this->rest_result( $this->rest( 'POST', self::ROUTE . '/step' ) );
		$this->assertSame( [ 500, 'wedocs_migration_failed' ], [ $result['status'], $result['code'] ] );
		$this->assertStringContainsString( 'A 1 title', $result['data']['message'] );
		$this->assertSame( 'running', $this->rest( 'GET', self::ROUTE )->get_data()['status'] );

		remove_filter( 'wp_insert_post_empty_content', $refuse, 10 );
		$this->run_to_the_end();
		$this->assertSame( [ 'A' => [ 'A 1 title', 'A 0 title' ] ], $this->tree() );
	}

	/**
	 * The old code asked for the ID in a list that is keyed by number, so an
	 * article with a low ID counted as moved.
	 */
	public function test_an_article_with_a_low_id_is_not_left_behind() {
		$category = $this->make_category( 'A', 1, 0 );
		$id       = self::factory()->post->create( [ 'post_type' => 'docs', 'import_id' => 2, 'post_title' => 'Low' ] );
		$this->assertSame( 2, $id );
		update_term_meta( $category, '_docs_order', "2,{$this->make_doc( 'High' )}" );
		update_option( 'wedocs_migrated_article_ids', [ 900001, 900002, 900003, 900004 ] );

		$this->rest( 'POST', self::ROUTE );
		$this->run_to_the_end();

		$this->assertSame( [ 'A' => [ 'Low', 'High title' ] ], $this->tree() );
	}

	/**
	 * A run of the old screen that stopped half way: its doc and its sections are used again.
	 */
	public function test_it_goes_on_where_the_old_screen_stopped() {
		$done   = $this->make_category( 'Done', 1, 1 );
		$parent = $this->make_doc( 'PARENT' );
		$this->make_category( 'Left', 2, 1 );
		update_option( 'wedocs_migrated_default_parent_doc', $parent );
		update_option( 'wedocs_migrated_categories', [ $done => $this->make_doc( 'DONE', 'publish', $parent, [ 'post_title' => 'Done' ] ) ] );
		update_option( 'wedocs_migrated_article_ids', [ (string) $this->docs['Done 0'] ] );
		wp_update_post( [ 'ID' => $this->docs['Done 0'], 'post_parent' => $this->docs['DONE'] ] );

		$ready = $this->rest( 'GET', self::ROUTE )->get_data();
		$this->assertSame( [ 'ready', 2, 4, 'PARENT title' ], [ $ready['status'], $ready['done'], $ready['total'], $ready['parent'] ] );
		$this->assertSame( [ [ 'title' => 'Left', 'articles' => 1 ] ], $ready['categories'] );

		$this->assertSame( 'PARENT title', $this->rest( 'POST', self::ROUTE, [ 'title' => 'Another' ] )->get_data()['parent'] );
		$this->run_to_the_end();
		$this->assertSame( [ 'Done' => [ 'Done 0 title' ], 'Left' => [ 'Left 0 title' ] ], $this->tree() );
	}

	/**
	 * An administrator of a site in a network may not store an iframe.
	 */
	public function test_an_article_keeps_its_content_without_unfiltered_html() {
		$this->make_category( 'A', 1, 1 );
		$this->act_as( 'administrator' );
		kses_init_filters();

		$this->rest( 'POST', self::ROUTE );
		$this->run_to_the_end();
		$filtered = has_filter( 'content_save_pre', 'wp_filter_post_kses' );
		kses_remove_filters();

		$this->assertStringContainsString( '<iframe', get_post( $this->docs['A 0'] )->post_content );
		$this->assertNotFalse( $filtered, 'The filters are back afterwards.' );
	}

	/**
	 * Only posts that are docs move, one in two lists goes to the first, and one that is gone is not counted.
	 */
	public function test_what_the_list_of_a_category_may_hold() {
		$page  = self::factory()->post->create( [ 'post_type' => 'page' ] );
		$first = $this->make_category( 'First', 1, 1 );
		$last  = $this->make_category( 'Last', 2, 1 );
		$list  = "{$this->docs['First 0']},$page,999999,{$this->docs['Last 0']}";
		update_term_meta( $last, '_docs_order', $list );

		$this->assertSame( 4, $this->rest( 'GET', self::ROUTE )->get_data()['total'] );
		$this->rest( 'POST', self::ROUTE );
		$this->run_to_the_end();

		$this->assertSame( [ 'First' => [ 'First 0 title' ], 'Last' => [ 'Last 0 title' ] ], $this->tree() );
		$this->assertSame( 'page', get_post_type( $page ) );
		$this->assertGreaterThan( 0, $first );
	}

	/**
	 * BetterDocs stores no position for a category made in the block editor or by
	 * an import, and lists no article that was saved outside its screens.
	 */
	public function test_what_betterdocs_has_no_order_for_is_brought_over_too() {
		$new = $this->make_category( 'New', 1, 2 );
		delete_term_meta( $new, 'doc_category_order' );
		delete_term_meta( $new, '_docs_order' );
		$old = $this->make_category( 'Old', 9, 2 );
		wp_set_object_terms( $this->make_doc( 'Not listed' ), $old, 'doc_category' );
		wp_set_object_terms( self::factory()->post->create( [ 'post_type' => 'page' ] ), $old, 'doc_category' );

		$this->assertSame( [ 'ready', 7 ], array_values( array_intersect_key( $this->rest( 'GET', self::ROUTE )->get_data(), [ 'status' => 1, 'total' => 1 ] ) ) );
		$this->rest( 'POST', self::ROUTE );
		$this->run_to_the_end();

		$this->assertSame(
			[
				'Old' => [ 'Not listed title', 'Old 1 title', 'Old 0 title' ],
				'New' => [ 'New 0 title', 'New 1 title' ],
			],
			$this->tree()
		);
	}

	/**
	 * Deleting the doc for good is how a migration is taken back: BetterDocs is asked again.
	 */
	public function test_deleting_the_doc_ends_the_run() {
		$this->make_category( 'A', 1, 30 );
		$this->rest( 'POST', self::ROUTE );
		$this->rest( 'POST', self::ROUTE . '/step' );
		wp_delete_post( get_option( 'wedocs_migrated_default_parent_doc' ), true );

		$state = $this->rest( 'GET', self::ROUTE )->get_data();
		$this->assertSame( [ 'ready', 0, '' ], [ $state['status'], $state['done'], $state['parent'] ] );
		$this->assertSame( 409, $this->rest( 'POST', self::ROUTE . '/step' )->get_status() );
	}

	public function test_bad_input() {
		$this->make_category( 'A', 1, 1 );

		foreach ( [ [ 'x' ], str_repeat( 'a', 65536 ) ] as $title ) {
			$this->assertSame( 400, $this->rest( 'POST', self::ROUTE, [ 'title' => $title ] )->get_status() );
		}

		$this->assertSame( 'Untitled Docs', $this->rest( 'POST', self::ROUTE, [ 'title' => ' ' ] )->get_data()['parent'] );
	}

	/**
	 * Another request holds the lock.
	 */
	public function test_a_step_waits_for_the_one_before_it() {
		global $wpdb;

		$this->make_category( 'A', 1, 1 );
		$this->rest( 'POST', self::ROUTE );

		$queries = [];
		add_filter(
			'query',
			static function ( $sql ) use ( &$queries ) {
				$queries[] = $sql;

				return 0 === strpos( $sql, 'SELECT GET_LOCK' ) ? "SELECT '0'" : $sql;
			}
		);

		$result = $this->rest_result( $this->rest( 'POST', self::ROUTE . '/step' ) );
		$this->assertSame( [ 503, 'wedocs_migration_busy' ], [ $result['status'], $result['code'] ] );
		$this->assertStringContainsString( md5( DB_NAME . $wpdb->prefix ), implode( $queries ) );
	}
}
