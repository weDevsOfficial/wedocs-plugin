<?php
/**
 * Who may do what with which doc on wedocs/v1/docs.
 *
 * @package WeDocs
 */

require_once __DIR__ . '/support/class-wedocs-docs-api-testcase.php';

/**
 * Every route, called by every role, on a doc in every state.
 */
class WeDocs_Docs_Rest_Roles_Test extends WeDocs_Docs_Api_TestCase {

	/**
	 * A doc in every state.
	 */
	public function set_up() {
		parent::set_up();

		$this->make_docs_in_every_state();
	}

	/**
	 * The status every route answers.
	 *
	 * Columns: published, draft, pending, private, password-protected, trashed,
	 * child of a private doc, vendor doc, id of another post type.
	 *
	 * @return array[]
	 */
	public function data_matrix() {
		$routes = [
			'read'               => [ 'GET', '/%d', [] ],
			'read tree'          => [ 'GET', '/%d/tree', [] ],
			'quick edit'         => [ 'POST', '/%d', [ 'title' => 'Changed' ] ],
			'trash'              => [ 'DELETE', '/%d', [] ],
			'delete permanently' => [ 'DELETE', '/%d', [ 'force' => true ] ],
			'restore'            => [ 'POST', '/%d/restore', [] ],
			'reorder'            => [ 'POST', '/order', [ 'ids' => [ '%d' ], 'offset' => 5 ] ],
			'change status'      => [ 'POST', '/status', [ 'ids' => [ '%d' ], 'status' => 'private' ] ],
			'create under it'    => [ 'POST', '', [ 'title' => 'New one', 'parent' => '%d' ] ],
		];

		$matrix = [
			// phpcs:disable WordPress.Arrays.MultipleStatementAlignment
			'read' => [
				'guest'         => '401 401 401 401 401 401 401 401 404',
				'subscriber'    => '403 403 403 403 403 403 403 403 404',
				'author'        => '403 403 403 403 403 403 403 403 404',
				'editor'        => '200 200 200 200 200 200 200 200 404',
				'administrator' => '200 200 200 200 200 200 200 200 404',
			],
			'read tree' => [
				'guest'         => '401 401 401 401 401 401 401 401 404',
				'subscriber'    => '403 403 403 403 403 403 403 403 404',
				'author'        => '403 403 403 403 403 403 403 403 404',
				'editor'        => '200 200 200 200 200 200 200 200 404',
				'administrator' => '200 200 200 200 200 200 200 200 404',
			],
			// 409: a doc in Trash is restored first.
			'quick edit' => [
				'guest'         => '401 401 401 401 401 401 401 401 404',
				'subscriber'    => '403 403 403 403 403 403 403 403 404',
				'author'        => '403 403 403 403 403 403 403 403 404',
				'editor'        => '200 200 200 200 200 409 200 200 404',
				'administrator' => '200 200 200 200 200 409 200 200 404',
			],
			// 409: it is in Trash already.
			'trash' => [
				'guest'         => '401 401 401 401 401 401 401 401 404',
				'subscriber'    => '403 403 403 403 403 403 403 403 404',
				'author'        => '403 403 403 403 403 403 403 403 404',
				'editor'        => '200 200 200 200 200 409 200 200 404',
				'administrator' => '200 200 200 200 200 409 200 200 404',
			],
			'delete permanently' => [
				'guest'         => '401 401 401 401 401 401 401 401 404',
				'subscriber'    => '403 403 403 403 403 403 403 403 404',
				'author'        => '403 403 403 403 403 403 403 403 404',
				'editor'        => '200 200 200 200 200 200 200 200 404',
				'administrator' => '200 200 200 200 200 200 200 200 404',
			],
			// 409: it is not in Trash.
			'restore' => [
				'guest'         => '401 401 401 401 401 401 401 401 404',
				'subscriber'    => '403 403 403 403 403 403 403 403 404',
				'author'        => '403 403 403 403 403 403 403 403 404',
				'editor'        => '409 409 409 409 409 200 409 409 404',
				'administrator' => '409 409 409 409 409 200 409 409 404',
			],
			// 403 on another post type: the request names no doc the caller may edit.
			'reorder' => [
				'guest'         => '401 401 401 401 401 401 401 401 401',
				'subscriber'    => '403 403 403 403 403 403 403 403 403',
				'author'        => '403 403 403 403 403 403 403 403 403',
				'editor'        => '200 200 200 200 200 200 200 200 403',
				'administrator' => '200 200 200 200 200 200 200 200 403',
			],
			'change status' => [
				'guest'         => '401 401 401 401 401 401 401 401 401',
				'subscriber'    => '403 403 403 403 403 403 403 403 403',
				'author'        => '403 403 403 403 403 403 403 403 403',
				'editor'        => '200 200 200 200 200 200 200 200 403',
				'administrator' => '200 200 200 200 200 200 200 200 403',
			],
			// 400: neither a doc in Trash nor a page can hold a section.
			'create under it' => [
				'guest'         => '401 401 401 401 401 401 401 401 401',
				'subscriber'    => '403 403 403 403 403 403 403 403 403',
				'author'        => '403 403 403 403 403 403 403 403 403',
				'editor'        => '201 201 201 201 201 400 201 201 400',
				'administrator' => '201 201 201 201 201 400 201 201 400',
			],
			// phpcs:enable
		];

		$cases = [];

		foreach ( $routes as $name => $request ) {
			foreach ( $matrix[ $name ] as $role => $expected ) {
				$cases[ "$name as $role" ] = [ $request, $role, $expected ];
			}
		}

		return $cases;
	}

	/**
	 * The role matrix.
	 *
	 * @dataProvider data_matrix
	 *
	 * @param array  $request  Method, path below /wedocs/v1/docs and parameters, with %d for the id.
	 * @param string $role     Role.
	 * @param string $expected Status for each doc.
	 */
	public function test_every_route_for_every_role_on_a_doc_in_every_state( $request, $role, $expected ) {
		list( $method, $path, $params ) = $request;

		$this->act_as( $role );

		$before = $this->stored();
		$actual = [];

		foreach ( $this->states as $state ) {
			$id   = $this->docs[ $state ];
			$body = json_decode( str_replace( '"%d"', (string) $id, wp_json_encode( $params ) ), true );

			$result   = $this->rest_result( $this->rest( $method, '/wedocs/v1/docs' . sprintf( $path, $id ), $body ) );
			$actual[] = $result['status'];

			// Nobody gets a body, a password, a login name or an address from these routes.
			foreach ( [ '_BODY', 'pw123', 'secretlogin', 'owner@secret.test' ] as $secret ) {
				$this->assertStringNotContainsString( $secret, $result['text'], "$state for $role" );
			}

			if ( $result['status'] >= 400 ) {
				$this->assertNotSame( '', $result['code'], "$state for $role" );
				$this->assertStringNotContainsString( $state . ' title', $result['text'], "$state for $role" );
			}
		}

		$this->assertSame( $expected, implode( ' ', $actual ) );

		if ( ! in_array( $role, [ 'editor', 'administrator' ], true ) ) {
			$this->assertSame( $before, $this->stored(), 'A refused request changed something.' );
		}
	}

	/**
	 * What the list and the Trash list hold for each role.
	 *
	 * @return array[]
	 */
	public function data_lists() {
		$all = [ 'PUBLISHED', 'DRAFT', 'PENDING', 'PRIVATE', 'PASSWORD', 'HIDING', 'VENDOR' ];

		return [
			'guest'               => [ 'guest', [], 401, [] ],
			'subscriber'          => [ 'subscriber', [], 403, [] ],
			'author'              => [ 'author', [], 403, [] ],
			'editor'              => [ 'editor', [], 200, $all ],
			'administrator'       => [ 'administrator', [], 200, $all ],
			'guest, Trash'        => [ 'guest', [ 'status' => 'trash' ], 401, [] ],
			'subscriber, Trash'   => [ 'subscriber', [ 'status' => 'trash' ], 403, [] ],
			'author, Trash'       => [ 'author', [ 'status' => 'trash' ], 403, [] ],
			'editor, Trash'       => [ 'editor', [ 'status' => 'trash' ], 200, [ 'TRASHED' ] ],
			'administrator Trash' => [ 'administrator', [ 'status' => 'trash' ], 200, [ 'TRASHED' ] ],
		];
	}

	/**
	 * The list: sections are not in it, other post types neither.
	 *
	 * @dataProvider data_lists
	 *
	 * @param string   $role   Role.
	 * @param array    $params Parameters.
	 * @param int      $status Expected status.
	 * @param string[] $names  Expected docs.
	 */
	public function test_who_lists_which_docs( $role, $params, $status, $names ) {
		$this->act_as( $role );

		$response = $this->rest( 'GET', '/wedocs/v1/docs', $params );
		$result   = $this->rest_result( $response );

		$this->assertSame( $status, $result['status'] );

		foreach ( [ '_BODY', 'pw123', 'secretlogin', 'owner@secret.test' ] as $secret ) {
			$this->assertStringNotContainsString( $secret, $result['text'] );
		}

		if ( 200 === $status ) {
			$this->assertSame( $this->ids_of( ...$names ), $this->rest_ids( $response ) );
		} else {
			$this->assertSame( 'wedocs_permission_failure', $result['code'] );
			$this->assertStringNotContainsString( ' title', $result['text'] );
		}
	}

	/**
	 * An author gets no say over a doc for having written it: weDocs gives the
	 * docs capabilities to administrators and editors only.
	 */
	public function test_the_author_role_is_refused_on_its_own_doc_too() {
		$author = $this->act_as( 'author' );
		$id     = $this->make_doc( 'OWN', 'draft', 0, [ 'post_author' => $author ] );

		foreach ( [ [ 'GET', "/$id" ], [ 'GET', "/$id/tree" ], [ 'POST', "/$id" ], [ 'DELETE', "/$id" ] ] as $request ) {
			$this->assertRestRefused( $this->rest( $request[0], '/wedocs/v1/docs' . $request[1], [] ), 'wedocs_permission_failure' );
		}
	}

	/**
	 * Every route of the namespace asks for a capability: none is open and none
	 * is left out of the matrix.
	 */
	public function test_every_docs_route_has_a_named_permission_callback() {
		$found = [];

		foreach ( rest_get_server()->get_routes( 'wedocs/v1' ) as $route => $handlers ) {
			foreach ( $handlers as $handler ) {
				if ( 0 !== strpos( $route, '/wedocs/v1/docs' ) ) {
					continue;
				}

				$this->assertIsArray( $handler['permission_callback'], $route );
				$found[] = implode( '|', array_keys( $handler['methods'] ) ) . ' ' . $route . ' ' . $handler['permission_callback'][1];
			}
		}

		$item = '/wedocs/v1/docs/(?P<id>-?\d+)';

		$this->assertSame(
			[
				'GET /wedocs/v1/docs get_items_permissions_check',
				'POST /wedocs/v1/docs create_item_permissions_check',
				'GET /wedocs/v1/docs/board get_items_permissions_check',
				'POST /wedocs/v1/docs/order reorder_items_permissions_check',
				'POST /wedocs/v1/docs/status update_status_permissions_check',
				"GET $item get_item_permissions_check",
				"POST|PUT|PATCH $item update_item_permissions_check",
				"DELETE $item delete_item_permissions_check",
				"GET $item/tree get_item_permissions_check",
				"POST $item/restore delete_item_permissions_check",
			],
			$found
		);
	}
}
