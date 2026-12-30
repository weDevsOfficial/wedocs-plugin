<?php
/**
 * How many database queries the docs routes of wedocs/v1 run.
 *
 * @package WeDocs
 */

require_once __DIR__ . '/support/class-wedocs-docs-api-testcase.php';

/**
 * On a site with 200 docs: no route runs a query per row.
 */
class WeDocs_Docs_Rest_Queries_Test extends WeDocs_Docs_Api_TestCase {

	/**
	 * Post IDs of the root docs.
	 *
	 * @var int[]
	 */
	private $roots = [];

	/**
	 * 10 docs with 4 sections each, and 150 articles in them, a third nested.
	 */
	public function set_up() {
		parent::set_up();

		for ( $root = 0; $root < 10; $root++ ) {
			$this->roots[] = $this->add_root( "R$root" );
		}

		$this->assertCount( 200, get_posts( [ 'post_type' => 'docs', 'numberposts' => -1, 'fields' => 'ids' ] ) );

		$this->act_as( 'editor' );
		rest_get_server();
	}

	/**
	 * Create one root doc with 4 sections and 15 articles: 20 docs.
	 *
	 * @param string $name Fixture name.
	 *
	 * @return int
	 */
	private function add_root( $name ) {
		$root = $this->make_doc( $name );

		for ( $s = 0; $s < 4; $s++ ) {
			$this->make_doc( "{$name}_S$s", 'publish', $root, [ 'menu_order' => $s ] );
		}

		for ( $a = 0; $a < 15; $a++ ) {
			$this->make_doc( "{$name}_A$a", 'publish', $this->docs[ $a < 10 ? "{$name}_S" . ( $a % 4 ) : "{$name}_A" . ( $a - 10 ) ], [ 'menu_order' => $a ] );
		}

		return $root;
	}

	/**
	 * Queries of some requests, each starting with an empty cache as a new page load does.
	 *
	 * @param array ...$requests Method, route and parameters of each.
	 *
	 * @return int
	 */
	private function queries( ...$requests ) {
		global $wpdb;

		$queries = 0;

		foreach ( $requests as $request ) {
			wp_cache_flush();
			wp_set_current_user( get_current_user_id() );
			$before = $wpdb->num_queries;

			$response = $this->rest( ...$request );

			$queries += $wpdb->num_queries - $before;
			$this->assertContains( $response->get_status(), [ 200, 201 ], $request[1] . ' ' . wp_json_encode( $response->get_data() ) );
		}

		return $queries;
	}

	/**
	 * A read runs the same queries whatever the number of docs it lists.
	 */
	public function test_a_read_does_not_run_a_query_per_doc() {
		$requests = [
			'list'         => [ 'GET', '/wedocs/v1/docs', [ 'per_page' => 100 ] ],
			'list, search' => [ 'GET', '/wedocs/v1/docs', [ 'per_page' => 100, 'search' => 'title' ] ],
			'tree'         => [ 'GET', '/wedocs/v1/docs/' . $this->roots[0] . '/tree' ],
			'board'        => [ 'GET', '/wedocs/v1/docs/board', [ 'per_page' => 100 ] ],
			'one doc'      => [ 'GET', '/wedocs/v1/docs/' . $this->roots[0] ],
		];
		$before   = [];

		// The first unpublished doc adds the queries that load them, all at once.
		$this->make_doc( 'DRAFT', 'draft', 0 );
		$this->make_doc( 'PRIVATE', 'private', 0 );
		// The first one in a section those that load what is above it, one for each level.
		$this->make_doc( 'NESTED', 'draft', $this->docs['R0_S1'] );

		foreach ( $requests as $name => $request ) {
			$before[ $name ] = $this->queries( $request );
		}

		$this->add_root( 'MORE' );

		for ( $i = 0; $i < 10; $i++ ) {
			$this->make_doc( "MORE_$i", 'publish', $this->docs['R0_S1'] );
			$this->make_doc( "MORE_D$i", 'draft', $this->docs['R0_S1'] );
		}

		foreach ( $requests as $name => $request ) {
			$this->assertSame( $before[ $name ], $this->queries( $request ), $name );
		}
	}
}
