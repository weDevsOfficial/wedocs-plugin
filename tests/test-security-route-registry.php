<?php
/**
 * Security regression tests: who gets past the permission check of every weDocs route.
 *
 * Most reports of the last releases were a route that let somebody in who
 * should not get in. The tables of the other tests name their routes; this one
 * asks WordPress for all of them, so that a route that is added later fails
 * here until somebody has decided who may use it.
 *
 * @package WeDocs
 */

/**
 * Every route of weDocs, as each role without the right to edit docs.
 */
class WeDocs_Security_Route_Registry_Test extends WeDocs_Security_TestCase {

	/**
	 * Roles that edit no docs, and a visitor.
	 *
	 * @var string[]
	 */
	const LOW = [ 'author', 'contributor', 'subscriber', 'visitor' ];

	/**
	 * What somebody without the right to edit docs may send. Each is limited by rate and checks the doc.
	 *
	 * @var string[]
	 */
	const OPEN_WRITES = [
		'POST /wedocs/v1/feedback/(?P<id>-?\d+)/vote',
		'POST /wedocs/v1/feedback/(?P<id>-?\d+)/mail',
		'POST /wedocs/v1/search/count',
		'POST /wedocs/v1/ai/summaries/(?P<id>-?\d+)/generate',
	];

	/**
	 * What a visitor may read. Each leaves out what the visitor may not see.
	 *
	 * @var string[]
	 */
	const OPEN_READS = [
		'/wedocs/v1/search',
		'/wedocs/v1/search/quick',
		'/wedocs/v1/ai/summaries/(?P<id>-?\d+)',
		'/wp/v2/docs',
		'/wp/v2/docs/(?P<id>[\d]+)',
		'/wp/v2/doc_tag',
		'/wp/v2/wedocs-faqs',
		'/wp/v2/wedocs-faqs/(?P<id>[\d]+)',
		'/wp/v2/wedocs-faq-groups',
	];

	/**
	 * What a role that edits no docs may read once it is logged in, with the roles.
	 *
	 * @var array<string, string[]>
	 */
	const LOGGED_IN_READS = [];

	/**
	 * Who gets past the permission check of each route and method.
	 *
	 * @return array<string, string[]> Roles of LOW by "METHOD route".
	 */
	private function passes() {
		$admin = self::factory()->user->create( [ 'role' => 'administrator' ] );
		$doc   = $this->make_doc( 'DOC' );
		$users = [ 'visitor' => 0 ];
		$types = [];

		foreach ( array_diff( self::LOW, [ 'visitor' ] ) as $role ) {
			$users[ $role ] = self::factory()->user->create( [ 'role' => $role ] );
		}

		// Something of an administrator for the ID in a route of each type.
		foreach ( get_post_types( [], 'objects' ) as $type ) {
			if ( preg_match( '/doc|faq/', $type->name ) ) {
				$types[ $type->rest_base ? $type->rest_base : $type->name ] = self::factory()->post->create( [ 'post_type' => $type->name, 'post_author' => $admin ] );
			}
		}

		$passes = [];

		foreach ( rest_get_server()->get_routes() as $route => $handlers ) {
			if ( ! preg_match( '#^/(wedocs[^/]*/v\d+/|wp/v2/(docs|doc_|wedocs))#', $route ) ) {
				continue;
			}

			$base = preg_match( '#^/wp/v2/([^/(]+)#', $route, $found ) ? $found[1] : '';
			$id   = $types[ $base ] ?? $doc;

			foreach ( $handlers as $handler ) {
				foreach ( array_keys( $handler['methods'] ) as $method ) {
					$this->assertIsCallable( $handler['permission_callback'] ?? null, "$method $route" );
					$this->assertNotSame( '__return_true', $handler['permission_callback'], "$method $route" );

					$passes[ "$method $route" ] = [];

					foreach ( $users as $role => $user ) {
						wp_set_current_user( $user );

						$request = new WP_REST_Request( $method, $route );
						$request->set_attributes( $handler );
						$request->set_url_params( [ 'id' => $id, 'parent' => $id ] );
						$request->set_default_params( array_map( static fn( $arg ) => is_array( $arg ) ? ( $arg['default'] ?? null ) : null, (array) ( $handler['args'] ?? [] ) ) );

						if ( true === call_user_func( $handler['permission_callback'], $request ) ) {
							$passes[ "$method $route" ][] = $role;
						}
					}
				}
			}
		}

		return $passes;
	}

	public function test_no_route_lets_somebody_write_who_edits_no_docs() {
		$open = [];

		foreach ( $this->passes() as $route => $roles ) {
			if ( 0 !== strpos( $route, 'GET ' ) && $roles ) {
				$open[] = $route;
			}
		}

		// A tag is added by who writes a doc of their own, as WordPress has it for posts.
		$open = array_values( array_diff( $open, [ 'POST /wp/v2/doc_tag' ] ) );

		sort( $open );
		$expected = self::OPEN_WRITES;
		sort( $expected );

		$this->assertSame( $expected, $open );
	}

	public function test_no_route_is_read_by_somebody_who_edits_no_docs_but_the_ones_named() {
		$open = [];

		foreach ( $this->passes() as $route => $roles ) {
			$route = substr( $route, 4 );

			if ( 0 === strpos( $route, '/' ) && ! in_array( $route, self::OPEN_READS, true ) && $roles ) {
				$open[ $route ] = $roles;
			}
		}

		ksort( $open );

		$this->assertSame( self::LOGGED_IN_READS, $open );
	}

	public function test_no_route_is_read_by_a_visitor_but_the_ones_named() {
		$open = [];

		foreach ( $this->passes() as $route => $roles ) {
			if ( 0 === strpos( $route, 'GET ' ) && in_array( 'visitor', $roles, true ) ) {
				$open[] = substr( $route, 4 );
			}
		}

		sort( $open );
		$expected = self::OPEN_READS;
		sort( $expected );

		$this->assertSame( $expected, $open );
	}
}
