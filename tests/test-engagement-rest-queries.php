<?php
/**
 * How many database queries the feedback, search and analytics routes of
 * wedocs/v1 run.
 *
 *   WEDOCS_QUERY_REPORT=1 vendor/bin/phpunit --filter WeDocs_Engagement_Rest_Queries_Test
 *
 * prints the numbers of the old and the new endpoints.
 *
 * @package WeDocs
 */

use WeDevs\WeDocs\REST\Manager;

/**
 * On a site with 200 docs, some of them unpublished: no route runs more queries
 * than the endpoint it replaces, but for the checks named below, and none runs a
 * query per row.
 */
class WeDocs_Engagement_Rest_Queries_Test extends WeDocs_Ajax_TestCase {

	/**
	 * Queries of a rate limit that opens its window: read it, write its start
	 * and its end. The old votes and reads had none; eval 10 asks for one.
	 *
	 * @var int
	 */
	const LIMIT = 3;

	/**
	 * Queries to look at the section and the doc above an article, and at its
	 * vendor flag. The old ajax actions did not ask whether the caller may read
	 * the doc.
	 *
	 * @var int
	 */
	const ACCESS = 3;

	/**
	 * Queries to find what is below the two unpublished docs, for the same reason.
	 *
	 * @var int
	 */
	const HIDDEN = 4;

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
	 * Eval 13.
	 */
	public function test_no_route_runs_more_queries_than_the_old_endpoint() {
		$mail  = [ 'name' => 'R', 'email' => 'r@example.org', 'subject' => 'S', 'message' => 'M' ];
		$votes = [ $this->docs['R0_A0'], $this->docs['R0_A1'], $this->docs['R0_A2'], $this->docs['R0_A3'] ];
		$help  = [ 'widget_id' => 'x', 'message' => 'M' ];

		// Name, queries the new one may run on top for a check the old one lacks, old request, new request.
		$table = [
			[ 'vote, block', self::LIMIT + self::ACCESS, [ 'ajax', 'wedocs_helpful_feedback_vote', [ 'post_id' => $votes[0], 'vote' => 'yes' ], 'wedocs_helpful_feedback_nonce' ], [ 'POST', "/wedocs/v1/feedback/$votes[1]/vote", [ 'vote' => 'yes' ] ] ],
			[ 'vote, REST', self::LIMIT + 1, [ 'POST', "/wp/v2/docs/$votes[2]/helpfullness", [ 'type' => 'positive' ] ], [ 'POST', "/wedocs/v1/feedback/$votes[3]/vote", [ 'vote' => 'yes' ] ] ],
			[ 'comment', self::ACCESS, [ 'ajax', 'wedocs_helpful_feedback', [ 'post_id' => $votes[0], 'feedback' => 'x' ], 'wedocs_helpful_vote' ], [ 'POST', "/wedocs/v1/feedback/$votes[1]/comment", [ 'feedback' => 'x' ] ] ],
			[ 'mail, ajax', self::ACCESS, [ 'ajax', 'wedocs_contact_feedback', [ 'doc_id' => $votes[0] ] + $mail, 'wedocs-ajax' ], [ 'POST', "/wedocs/v1/feedback/$votes[1]/mail", $mail ] ],
			[ 'mail, REST', self::ACCESS, [ 'POST', "/wp/v2/docs/$votes[0]/feedback", $mail ], [ 'POST', "/wedocs/v1/feedback/$votes[1]/mail", $mail ] ],
			[ 'help form', 0, [ 'ajax', 'wedocs_need_help_submit', $help, 'wedocs_need_help_x' ], [ 'POST', '/wedocs/v1/feedback/help', $help + [ 'nonce' => $this->nonce( 'wedocs_need_help_x' ) ] ] ],
			[ 'most helpful', self::LIMIT + self::HIDDEN, [ 'GET', '/wp/v2/docs/helpfulness' ], [ 'GET', '/wedocs/v1/feedback/most-helpful' ] ],
			[ 'search, 10 results', self::LIMIT, [ 'GET', '/wp/v2/docs/search', [ 'query' => 'title' ] ], [ 'GET', '/wedocs/v1/search', [ 'query' => 'title' ] ] ],
			[ 'search in a doc', self::LIMIT, [ 'GET', '/wp/v2/docs/search', [ 'query' => 'title', 'in' => $this->docs['R1'] ] ], [ 'GET', '/wedocs/v1/search', [ 'query' => 'title', 'in' => $this->docs['R1'] ] ] ],
			[ 'quick search', self::LIMIT, [ 'ajax', 'wedocs_quick_search', [ 'query' => 'title' ], 'wedocs-ajax' ], [ 'GET', '/wedocs/v1/search/quick', [ 'query' => 'title' ] ] ],
			[ 'search modal, 160 docs', self::LIMIT, [ 'ajax', 'wedocs_get_docs', [], 'wedocs-ajax' ], [ 'GET', '/wedocs/v1/search/modal' ] ],
		];

		foreach ( $table as $index => list( , , $old, $new ) ) {
			$table[ $index ][2] = $this->queries( $old );
			$table[ $index ][3] = $this->queries( $new );
		}

		$this->act_as( 'administrator' );
		$table[] = [ 'vendor search modal', 0, $this->queries( [ 'ajax', 'wedocs_get_vendor_docs', [], 'wedocs-ajax' ] ), $this->queries( [ 'GET', '/wedocs/v1/search/vendor-modal' ] ) ];
		$table[] = [ 'analytics', 0, $this->queries( [ 'GET', '/wp/v2/docs/dashboard-stats' ] ), $this->queries( [ 'GET', '/wedocs/v1/analytics' ] ) ];

		if ( getenv( 'WEDOCS_QUERY_REPORT' ) ) {
			foreach ( $table as list( $name, $extra, $old, $new ) ) {
				fwrite( STDERR, sprintf( "%-24s old %4d   new %4d   allowed on top %d\n", $name, $old, $new, $extra ) );
			}
		}

		foreach ( $table as list( $name, $extra, $old, $new ) ) {
			$this->assertLessThanOrEqual( $old + $extra, $new, $name );
		}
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
