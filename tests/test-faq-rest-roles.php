<?php
/**
 * Who may do what on wedocs/v1/faqs and wedocs/v1/faq-groups.
 *
 * @package WeDocs
 */

require_once __DIR__ . '/support/class-wedocs-faq-testcase.php';

/**
 * Every route, called by every role, on a question in every state.
 */
class WeDocs_Faq_Rest_Roles_Test extends WeDocs_Faq_TestCase {

	/**
	 * Columns: published, draft, pending, private, password-protected, trashed,
	 * id of a doc, id of a user's own post, an id that does not exist.
	 *
	 * @return array[]
	 */
	public function data_questions() {
		$requests = [
			'read'   => [ 'GET', '/%d', [] ],
			'change' => [ 'POST', '/%d', [ 'question' => 'Changed' ] ],
			'delete' => [ 'DELETE', '/%d', [] ],
			'order'  => [ 'POST', '/order', [ 'ids' => [ '%d' ] ] ],
		];
		$rows     = [
			'guest'         => [ '401 401 401 401 401 404 404 404 404', '401 401 401 401 401 401 401 401 401' ],
			'subscriber'    => [ '403 403 403 403 403 404 404 404 404', '403 403 403 403 403 403 403 403 403' ],
			'author'        => [ '403 403 403 403 403 404 404 404 404', '403 403 403 403 403 403 403 403 403' ],
			'editor'        => [ '200 200 200 200 200 404 404 404 404', '200 200 200 200 200 403 403 403 403' ],
			'administrator' => [ '200 200 200 200 200 404 404 404 404', '200 200 200 200 200 403 403 403 403' ],
		];
		$cases    = [];

		foreach ( $requests as $name => $request ) {
			foreach ( $rows as $role => $expected ) {
				$cases[ "$name as $role" ] = [ $request, $role, $expected[ 'order' === $name ? 1 : 0 ] ];
			}
		}

		return $cases;
	}

	/**
	 * @dataProvider data_questions
	 *
	 * @param array  $request  Method, path and parameters, with %d for the id.
	 * @param string $role     Role.
	 * @param string $expected Status for each question.
	 */
	public function test_every_question_route( $request, $role, $expected ) {
		$owner = self::factory()->user->create( [ 'role' => 'administrator', 'user_login' => 'secretlogin', 'user_email' => 'owner@secret.test' ] );
		$group = $this->make_group( 'SECRET group' );
		$own   = $this->act_as( $role );
		$ids   = [];

		foreach ( [ 'publish', 'draft', 'pending', 'private' ] as $status ) {
			$ids[] = $this->make_faq( 'SECRET question', $group, 9, [ 'post_status' => $status, 'post_author' => $owner ] );
		}

		$ids[] = $this->make_faq( 'SECRET question', $group, 9, [ 'post_password' => 'pw123', 'post_author' => $owner ] );
		$ids[] = $this->make_faq( 'SECRET question', $group, 9, [ 'post_status' => 'trash', 'post_author' => $owner ] );
		$ids[] = $this->make_doc( 'SECRET' );
		$ids[] = self::factory()->post->create( [ 'post_author' => $own, 'post_title' => 'SECRET post' ] );
		$ids[] = 999999;

		$before = $this->stored();
		$actual = [];

		foreach ( $ids as $id ) {
			$result   = $this->rest_result( $this->rest( $request[0], '/wedocs/v1/faqs' . sprintf( $request[1], $id ), json_decode( str_replace( '"%d"', (string) $id, wp_json_encode( $request[2] ) ), true ) ) );
			$actual[] = $result['status'];

			foreach ( [ 'pw123', 'secretlogin', 'owner@secret.test' ] as $secret ) {
				$this->assertStringNotContainsString( $secret, $result['text'] );
			}

			if ( $result['status'] >= 400 ) {
				$this->assertNotSame( '', $result['code'] );
				$this->assertStringNotContainsString( 'SECRET', $result['text'] );
			}
		}

		$this->assertSame( $expected, implode( ' ', $actual ) );

		if ( false === strpos( $expected, '200' ) ) {
			$this->assertSame( $before, $this->stored(), 'A refused request changed something.' );
		}
	}

	/**
	 * Columns: a group, an empty group, a doc tag, an id that does not exist.
	 *
	 * @return array[]
	 */
	public function data_groups() {
		$requests = [
			'change'    => [ 'POST', '/%d', [ 'name' => 'Changed' ], 200 ],
			'switch'    => [ 'POST', '/%d', [ 'active' => false ], 200 ],
			'duplicate' => [ 'POST', '/%d/duplicate', [], 201 ],
			'delete'    => [ 'DELETE', '/%d', [], 200 ],
		];
		$cases    = [];

		foreach ( $requests as $name => $request ) {
			foreach ( [ 'guest' => 401, 'subscriber' => 403, 'author' => 403, 'editor' => $request[3], 'administrator' => $request[3] ] as $role => $status ) {
				$cases[ "$name as $role" ] = [ $request, $role, "$status $status 404 404" ];
			}
		}

		return $cases;
	}

	/**
	 * @dataProvider data_groups
	 *
	 * @param array  $request  Method, path and parameters, with %d for the id.
	 * @param string $role     Role.
	 * @param string $expected Status for each group.
	 */
	public function test_every_group_route( $request, $role, $expected ) {
		$ids = [
			$this->make_group( 'SECRET group' ),
			$this->make_group( 'SECRET empty group' ),
			self::factory()->term->create( [ 'taxonomy' => 'doc_tag', 'name' => 'SECRET tag' ] ),
			999999,
		];
		$this->make_faq( 'SECRET question', $ids[0] );
		$this->act_as( $role );

		$before = $this->stored();
		$actual = [];

		foreach ( $ids as $id ) {
			$result   = $this->rest_result( $this->rest( $request[0], '/wedocs/v1/faq-groups' . sprintf( $request[1], $id ), $request[2] ) );
			$actual[] = $result['status'];

			if ( $result['status'] >= 400 ) {
				$this->assertStringNotContainsString( 'SECRET', $result['text'] );
			}
		}

		$this->assertSame( $expected, implode( ' ', $actual ) );

		if ( false === strpos( $expected, '20' ) ) {
			$this->assertSame( $before, $this->stored(), 'A refused request changed something.' );
		}
	}

	/**
	 * Routes without an id.
	 *
	 * @return array[]
	 */
	public function data_collections() {
		$cases = [];

		foreach ( [ 'guest' => 401, 'subscriber' => 403, 'author' => 403, 'editor' => 0, 'administrator' => 0 ] as $role => $status ) {
			$cases[ "list as $role" ]              = [ $role, 'GET', 'faq-groups', [], $status ? $status : 200 ];
			$cases[ "create a group as $role" ]    = [ $role, 'POST', 'faq-groups', [ 'name' => 'New' ], $status ? $status : 201 ];
			$cases[ "order the groups as $role" ]  = [ $role, 'POST', 'faq-groups/order', [ 'ids' => [ '%d' ] ], $status ? $status : 200 ];
			$cases[ "create a question as $role" ] = [ $role, 'POST', 'faqs', [ 'question' => 'New?', 'answer' => 'Yes', 'groups' => [ '%d' ] ], $status ? $status : 201 ];
		}

		return $cases;
	}

	/**
	 * @dataProvider data_collections
	 *
	 * @param string $role   Role.
	 * @param string $method Method.
	 * @param string $route  Route.
	 * @param array  $params Parameters, with %d for the id of the group.
	 * @param int    $status Expected status.
	 */
	public function test_every_route_without_an_id( $role, $method, $route, $params, $status ) {
		$group = $this->make_group( 'SECRET group' );
		$this->act_as( $role );

		$before = $this->stored();
		$result = $this->rest_result( $this->rest( $method, "/wedocs/v1/$route", json_decode( str_replace( '"%d"', (string) $group, wp_json_encode( $params ) ), true ) ) );

		$this->assertSame( $status, $result['status'] );

		if ( $status >= 400 ) {
			$this->assertSame( 'wedocs_permission_failure', $result['code'] );
			$this->assertStringNotContainsString( 'SECRET', $result['text'] );
			$this->assertSame( $before, $this->stored() );
		}
	}

	/**
	 * Somebody who edits docs, but not those of others, as a custom role may.
	 */
	public function test_a_user_without_a_say_over_a_question_cannot_reach_it_through_its_group() {
		$group  = $this->make_group( 'Group' );
		$public = $this->make_faq( 'Theirs?', $group );
		$hidden = $this->make_faq( 'Their draft?', $group, 1, [ 'post_status' => 'draft' ] );
		$user   = self::factory()->user->create_and_get( [ 'role' => 'subscriber' ] );
		$user->add_cap( 'edit_docs' );
		wp_set_current_user( $user->ID );

		$rows = $this->rest( 'GET', '/wedocs/v1/faq-groups' )->get_data()[0]['questions'];
		$this->assertSame( [ [ $public, false ] ], [ [ $rows[0]['id'], $rows[0]['editable'] ] ] );
		$this->assertCount( 1, $rows, "Somebody else's draft is not listed." );

		$this->assertRestRefused( $this->rest( 'GET', "/wedocs/v1/faqs/$hidden" ), 'wedocs_permission_failure' );
		$this->assertRestRefused( $this->rest( 'POST', '/wedocs/v1/faqs/order', [ 'ids' => [ $public ] ] ), 'wedocs_permission_failure' );
		$this->assertRestRefused( $this->rest( 'POST', '/wedocs/v1/faqs', [ 'question' => 'a', 'answer' => 'b', 'groups' => [ $group ] ] ), 'wedocs_permission_failure' );
		$this->assertRestRefused( $this->rest( 'POST', "/wedocs/v1/faq-groups/$group/duplicate" ), 'wedocs_permission_failure' );

		// Publishing alone does not open the questions of others either.
		$user->add_cap( 'publish_docs' );
		wp_set_current_user( $user->ID );
		$this->assertRestRefused( $this->rest( 'POST', "/wedocs/v1/faq-groups/$group/duplicate" ), 'wedocs_permission_failure' );

		// Who may not edit a question may not delete it, and the REST API of WordPress agrees.
		foreach ( [ "/wedocs/v1/faqs/$public", "/wedocs/v1/faq-groups/$group", "/wp/v2/wedocs-faqs/$public" ] as $route ) {
			$this->assertSame( 403, $this->rest( 'DELETE', $route )->get_status(), $route );
		}

		$this->assertSame( 'publish', get_post_status( $public ) );

		add_filter(
			'map_meta_cap',
			static function ( $caps, $cap ) {
				return 'delete_post' === $cap ? [ 'do_not_allow' ] : $caps;
			},
			10,
			2
		);
		$this->act_as( 'editor' );
		$this->assertRestRefused( $this->rest( 'DELETE', "/wedocs/v1/faq-groups/$group" ), 'wedocs_permission_failure' );
		$this->assertNotNull( get_post( $public ) );
	}

	/**
	 * Every route asks for a capability, and none is missing above.
	 */
	public function test_every_route_has_a_named_permission_callback() {
		$found = [];

		foreach ( rest_get_server()->get_routes( 'wedocs/v1' ) as $route => $handlers ) {
			foreach ( $handlers as $handler ) {
				if ( preg_match( '#^/wedocs/v1/(faq|migration)#', $route ) ) {
					$this->assertIsArray( $handler['permission_callback'], $route );
					$found[] = implode( '|', array_keys( $handler['methods'] ) ) . ' ' . str_replace( [ '/wedocs/v1/', '(?P<id>-?\d+)' ], [ '', '{id}' ], $route ) . ' ' . $handler['permission_callback'][1];
				}
			}
		}

		$this->assertSame(
			[
				'GET faq-groups manage_permissions_check',
				'POST faq-groups manage_permissions_check',
				'POST faq-groups/order manage_permissions_check',
				'POST|PUT|PATCH faq-groups/{id} update_item_permissions_check',
				'DELETE faq-groups/{id} delete_item_permissions_check',
				'POST faq-groups/{id}/duplicate duplicate_item_permissions_check',
				'POST faqs create_item_permissions_check',
				'POST faqs/order reorder_items_permissions_check',
				'GET faqs/{id} update_item_permissions_check',
				'POST|PUT|PATCH faqs/{id} update_item_permissions_check',
				'DELETE faqs/{id} delete_item_permissions_check',
				'GET migration admin_permissions_check',
				'POST migration admin_permissions_check',
				'POST migration/step admin_permissions_check',
			],
			$found
		);
	}
}
