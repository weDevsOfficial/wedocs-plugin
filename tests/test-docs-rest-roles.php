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
			'delete from Trash'  => [ 'DELETE', '/trash/%d', [] ],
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
			'delete from Trash' => [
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
	 * Without weDocs Pro an editor can see the list and still have no say over the docs of others.
	 */
	public function test_the_list_leaves_out_unpublished_docs_the_caller_may_not_read() {
		$editor = get_userdata( $this->user_id( 'editor' ) );

		foreach ( [ 'edit_docs', 'edit_others_docs', 'edit_private_docs', 'read_private_docs' ] as $cap ) {
			$editor->add_cap( $cap, false );
		}

		$this->act_as( 'editor' );
		$own = $this->make_doc( 'OWN', 'draft', 0, [ 'post_author' => $editor->ID ] );

		foreach ( [ '', '/board' ] as $route ) {
			$answer = $this->rest( 'GET', "/wedocs/v1/docs$route" );
			$ids    = $this->rest_ids( $answer );

			$this->assertSame( 200, $answer->get_status() );
			$this->assertContains( $this->docs['PUBLISHED'], $ids );
			$this->assertContains( $own, $ids );
			$this->assertSame( [], array_intersect( $this->ids_of( 'DRAFT', 'PENDING', 'PRIVATE' ), $ids ), $route );
		}

		$this->assertSame( 403, $this->rest( 'GET', '/wedocs/v1/docs', [ 'status' => 'trash' ] )->get_status() );
	}

	/**
	 * A role that edits only its own docs sees Trash, but not what others put there. Sections are listed in it too.
	 */
	public function test_trash_leaves_out_docs_the_caller_may_not_read() {
		$editor = get_userdata( $this->user_id( 'editor' ) );

		foreach ( [ 'edit_others_docs', 'edit_private_docs', 'read_private_docs' ] as $cap ) {
			$editor->add_cap( $cap, false );
		}

		$this->make_doc( 'OTHERS', 'trash', $this->docs['PUBLISHED'] );
		$own = $this->make_doc( 'OWN', 'trash', $this->docs['PUBLISHED'], [ 'post_author' => $editor->ID ] );
		$this->act_as( 'editor' );

		$this->assertSame( [ $own ], $this->rest_ids( $this->rest( 'GET', '/wedocs/v1/docs', [ 'status' => 'trash' ] ) ) );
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
				'GET /wedocs/v1/docs/trash get_items_permissions_check',
				'DELETE /wedocs/v1/docs/trash get_items_permissions_check',
				'DELETE /wedocs/v1/docs/trash/(?P<id>-?\d+) item_permissions_check',
				"POST $item/restore item_permissions_check",
			],
			$found
		);
	}

	/**
	 * Send a request to a route of docs.
	 *
	 * @return int Status.
	 */
	private function status_of( $route, $params ) {
		return $this->rest( 'POST', $route, $params )->get_status();
	}

	/**
	 * An add-on can keep somebody who edits docs from starting a new one. None
	 * of the ways to a doc at the top is open to them then; a place below a doc
	 * they may edit is.
	 *
	 * @testWith ["/wp/v2/docs"]
	 *           ["/wedocs/v1/docs"]
	 */
	public function test_who_may_not_start_a_doc_gets_none_at_the_top( $route ) {
		$this->act_as( 'editor' );

		$root    = $this->make_doc( 'ROOT' );
		$section = $this->make_doc( 'SECTION', 'publish', $root );
		$closed  = $this->make_doc( 'CLOSED' );
		$auto    = $this->make_doc( 'AUTO', 'auto-draft' );
		$this->forbid_editing( 'CLOSED' );

		$refused = [
			'create'         => [ $route, [ 'title' => 'New one', 'status' => 'publish' ] ],
			'in a closed'    => [ $route, [ 'title' => 'New one', 'parent' => $closed ] ],
			'move to top'    => [ "$route/$section", [ 'parent' => 0 ] ],
			'move to closed' => [ "$route/$section", [ 'parent' => $closed ] ],
		];

		if ( '/wp/v2/docs' === $route ) {
			$refused['save the auto-draft of the editor'] = [ "$route/$auto", [ 'title' => 'New one', 'status' => 'publish' ] ];
		}

		add_filter( 'wedocs_user_can_create_docs', '__return_false' );
		$before = $this->stored();

		foreach ( $refused as $name => $request ) {
			$this->assertSame( 403, $this->status_of( ...$request ), $name );
		}

		$this->assertSame( $before, $this->stored() );

		// What they may do.
		$this->assertSame( 201, $this->status_of( $route, [ 'title' => 'New section', 'parent' => $root ] ) );
		$this->assertSame( 200, $this->status_of( "$route/$root", [ 'title' => 'Changed', 'parent' => 0 ] ) );
		$this->assertSame( 200, $this->status_of( "$route/$section", [ 'title' => 'Changed' ] ) );

		// And who may start a doc.
		remove_filter( 'wedocs_user_can_create_docs', '__return_false' );

		foreach ( array_diff_key( $refused, [ 'in a closed' => 1, 'move to closed' => 1 ] ) as $name => $request ) {
			$this->assertContains( $this->status_of( ...$request ), [ 200, 201 ], $name );
		}
	}

	/**
	 * The editor does not open for a doc that could not be saved.
	 */
	public function test_the_editor_for_a_new_doc_is_closed_to_who_may_not_start_one() {
		$this->act_as( 'editor' );
		$GLOBALS['typenow'] = 'docs';

		do_action( 'load-post-new.php' );

		add_filter( 'wedocs_user_can_create_docs', '__return_false' );
		$GLOBALS['typenow'] = 'page';
		do_action( 'load-post-new.php' );

		$GLOBALS['typenow'] = 'docs';
		$this->expectException( WPDieException::class );
		$this->expectExceptionMessage( 'You may work on the docs that are there' );

		try {
			do_action( 'load-post-new.php' );
		} finally {
			unset( $GLOBALS['typenow'] );
		}
	}
}
