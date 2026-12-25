<?php
/**
 * Security regression tests: what the REST API lets a caller read.
 *
 * Numbers in the test docblocks are the invariants of
 * docs/openspec/architecture-revamp/inventory/free-security.md.
 *
 * @package WeDocs
 */

/**
 * REST read routes never hand out docs the caller cannot read.
 */
class WeDocs_Security_Rest_Read_Test extends WeDocs_Security_TestCase {

	/**
	 * Roles that hold no docs capability.
	 *
	 * @var string[]
	 */
	private $low_roles = [ 'subscriber', 'contributor', 'author' ];

	/**
	 * Build the tree of the inventory notes.
	 */
	public function set_up() {
		parent::set_up();

		$this->make_visibility_tree();
	}

	/**
	 * Invariant 2.
	 */
	public function test_visitor_lists_only_published_docs_with_published_ancestors() {
		$this->assertSame(
			$this->ids_of( 'PUB', 'PUB_S' ),
			$this->rest_ids( $this->rest( 'GET', '/wp/v2/docs', [ 'per_page' => 50 ] ) )
		);
	}

	/**
	 * Invariant 2.
	 */
	public function test_low_roles_list_only_published_docs_with_published_ancestors() {
		foreach ( $this->low_roles as $role ) {
			$this->act_as( $role );

			$this->assertSame(
				$this->ids_of( 'PUB', 'PUB_S' ),
				$this->rest_ids( $this->rest( 'GET', '/wp/v2/docs', [ 'per_page' => 50 ] ) ),
				$role
			);
		}
	}

	/**
	 * Invariant 2.
	 */
	public function test_visitor_cannot_fetch_hidden_docs_with_include() {
		$response = $this->rest(
			'GET',
			'/wp/v2/docs',
			[ 'include' => $this->ids_of( 'S_hidden', 'A_hidden', 'S_hidden_draft' ) ]
		);

		$this->assertSame( [], $this->rest_ids( $response ) );
	}

	/**
	 * Invariant 2.
	 */
	public function test_include_of_hidden_and_visible_docs_returns_the_visible_ones() {
		$response = $this->rest(
			'GET',
			'/wp/v2/docs',
			[ 'include' => [ $this->docs['S_hidden'], $this->docs['PUB_S'] ] ]
		);

		$this->assertSame( [ $this->docs['PUB_S'] ], $this->rest_ids( $response ) );
	}

	/**
	 * Invariant 2.
	 */
	public function test_editor_who_reads_the_private_doc_gets_its_sections_with_include() {
		$this->act_as( 'editor' );

		$response = $this->rest( 'GET', '/wp/v2/docs', [ 'include' => [ $this->docs['S_hidden'] ] ] );

		$this->assertSame( [ $this->docs['S_hidden'] ], $this->rest_ids( $response ) );
	}

	/**
	 * Read routes under a doc id.
	 *
	 * @param int $id Doc id.
	 *
	 * @return string[]
	 */
	private function item_routes( $id ) {
		return [
			"/wp/v2/docs/{$id}",
			"/wp/v2/docs/{$id}/parents",
			"/wp/v2/docs/{$id}/ai-summary",
		];
	}

	/**
	 * Assert that every read route of the hidden docs refuses the current user.
	 *
	 * @param string[] $names Fixture names.
	 *
	 * @return void
	 */
	private function assertHiddenDocsRefused( $names ) {
		foreach ( $names as $name ) {
			update_post_meta( $this->docs[ $name ], '_wedocs_ai_summary', 'SUMMARY_OF_' . $name );

			foreach ( $this->item_routes( $this->docs[ $name ] ) as $route ) {
				$response = $this->rest( 'GET', $route );
				$text     = $this->rest_result( $response )['text'];

				$this->assertRestRefused( $response, 'rest_forbidden' );
				$this->assertStringNotContainsString( get_post( $this->docs[ $name ] )->post_title, $text, $route );
				$this->assertStringNotContainsString( $name . '_BODY', $text, $route );
				$this->assertStringNotContainsString( 'SUMMARY_OF_', $text, $route );
			}
		}
	}

	/**
	 * Invariant 3.
	 */
	public function test_visitor_cannot_read_a_hidden_doc_or_any_route_under_it() {
		$this->assertHiddenDocsRefused( [ 'S_hidden', 'A_hidden', 'S_hidden_draft' ] );
	}

	/**
	 * Invariant 3.
	 */
	public function test_low_roles_cannot_read_a_hidden_doc_or_any_route_under_it() {
		foreach ( $this->low_roles as $role ) {
			$this->act_as( $role );
			$this->assertHiddenDocsRefused( [ 'S_hidden', 'A_hidden', 'S_hidden_draft' ] );
		}
	}

	/**
	 * Invariant 3. WordPress matches REST routes without regard to case.
	 */
	public function test_route_letter_case_does_not_get_past_the_hidden_doc_guard() {
		foreach ( [ 'S_hidden', 'A_hidden' ] as $name ) {
			$id = $this->docs[ $name ];

			foreach ( [ "/wp/V2/DOCS/{$id}/parents", "/WP/v2/Docs/{$id}", "/wp/v2/DOCS/{$id}/AI-SUMMARY" ] as $route ) {
				$response = $this->rest( 'GET', $route );

				$this->assertRestRefused( $response, 'rest_forbidden' );
				$this->assertStringNotContainsString( $name . '_BODY', $this->rest_result( $response )['text'], $route );
			}
		}
	}

	/**
	 * Invariant 3.
	 */
	public function test_editor_who_reads_the_private_doc_reads_the_docs_under_it() {
		$this->act_as( 'editor' );

		foreach ( [ 'S_hidden', 'A_hidden', 'S_hidden_draft' ] as $name ) {
			$response = $this->rest( 'GET', '/wp/v2/docs/' . $this->docs[ $name ] );

			$this->assertSame( 200, $response->get_status(), $name );
			$this->assertSame( $this->docs[ $name ], $response->get_data()['id'] );
		}
	}

	/**
	 * Invariant 3. Republishing the doc above brings its content back.
	 */
	public function test_hidden_doc_is_readable_again_once_the_doc_above_is_published() {
		wp_update_post(
			[
				'ID'          => $this->docs['P_priv'],
				'post_status' => 'publish',
			]
		);

		$response = $this->rest( 'GET', '/wp/v2/docs/' . $this->docs['S_hidden'] );

		$this->assertSame( 200, $response->get_status() );
	}

	/**
	 * Invariant 4.
	 */
	public function test_parents_tree_lists_only_docs_the_visitor_can_read() {
		$this->make_doc( 'D_child', 'draft', $this->docs['PUB'] );
		$this->make_doc( 'PR_child', 'private', $this->docs['PUB'] );
		$this->make_doc( 'PE_child', 'pending', $this->docs['PUB'] );

		$response = $this->rest( 'GET', '/wp/v2/docs/' . $this->docs['PUB_S'] . '/parents' );

		$this->assertSame( $this->ids_of( 'PUB', 'PUB_S' ), $this->rest_ids( $response ) );
	}

	/**
	 * Invariant 4.
	 */
	public function test_visitor_cannot_ask_for_the_parents_of_an_unpublished_doc() {
		$this->make_doc( 'PENDING', 'pending' );

		foreach ( [ 'P_draft', 'P_priv', 'PENDING' ] as $name ) {
			$response = $this->rest( 'GET', '/wp/v2/docs/' . $this->docs[ $name ] . '/parents' );
			$result   = $this->rest_result( $response );

			$this->assertSame( 401, $result['status'], $name );
			$this->assertSame( 'rest_cannot_read', $result['code'], $name );
			$this->assertStringNotContainsString( $name . '_BODY', $result['text'] );
		}
	}

	/**
	 * Invariant 4.
	 */
	public function test_low_roles_cannot_ask_for_the_parents_of_an_unpublished_doc() {
		foreach ( $this->low_roles as $role ) {
			$this->act_as( $role );

			foreach ( [ 'P_draft', 'P_priv' ] as $name ) {
				$response = $this->rest( 'GET', '/wp/v2/docs/' . $this->docs[ $name ] . '/parents' );
				$result   = $this->rest_result( $response );

				$this->assertSame( 403, $result['status'], "$role $name" );
				$this->assertSame( 'rest_cannot_read', $result['code'], "$role $name" );
				$this->assertStringNotContainsString( $name . '_BODY', $result['text'] );
			}
		}
	}

	/**
	 * Invariant 4.
	 */
	public function test_nobody_gets_the_parents_of_a_trashed_doc() {
		wp_trash_post( $this->docs['PUB_S'] );

		foreach ( [ 'guest', 'subscriber', 'editor', 'administrator' ] as $role ) {
			$this->act_as( $role );

			$result = $this->rest_result( $this->rest( 'GET', '/wp/v2/docs/' . $this->docs['PUB_S'] . '/parents' ) );

			$this->assertSame( 403, $result['status'], $role );
			$this->assertSame( 'rest_cannot_read', $result['code'], $role );
		}
	}

	/**
	 * Invariant 4.
	 */
	public function test_parents_of_a_post_that_is_not_a_doc_is_not_found() {
		$page   = self::factory()->post->create( [ 'post_type' => 'page' ] );
		$result = $this->rest_result( $this->rest( 'GET', "/wp/v2/docs/{$page}/parents" ) );

		$this->assertSame( 404, $result['status'] );
		$this->assertSame( 'rest_doc_invalid_id', $result['code'] );
	}

	/**
	 * Invariant 4. The tree is filtered on its own, not only by the guard that
	 * refuses a hidden doc id before the route runs.
	 */
	public function test_parents_tree_hides_unreadable_docs_without_the_item_guard() {
		remove_all_filters( 'rest_request_before_callbacks' );

		$response = $this->rest( 'GET', '/wp/v2/docs/' . $this->docs['S_hidden'] . '/parents' );
		$text     = $this->rest_result( $response )['text'];

		$this->assertSame( [], $this->rest_ids( $response ) );
		$this->assertStringNotContainsString( '_BODY', $text );
	}

	/**
	 * Invariant 5.
	 */
	public function test_visitor_cannot_find_hidden_docs_through_docs_search() {
		foreach ( [ 'S_hidden_BODY', 'A_hidden_BODY', 'S_hidden_draft_BODY', 'Secret' ] as $word ) {
			$response = $this->rest( 'GET', '/wp/v2/docs/search', [ 'query' => $word ] );

			$this->assertSame( [], $this->rest_ids( $response ), $word );
		}
	}

	/**
	 * Invariant 5.
	 */
	public function test_docs_search_inside_an_unpublished_doc_returns_nothing() {
		foreach ( [ 'P_priv', 'P_draft' ] as $name ) {
			$response = $this->rest(
				'GET',
				'/wp/v2/docs/search',
				[
					'query' => '',
					'in'    => $this->docs[ $name ],
				]
			);

			$this->assertSame( [], $this->rest_ids( $response ), $name );
		}
	}

	/**
	 * Invariant 5.
	 */
	public function test_docs_search_inside_a_published_doc_returns_its_docs() {
		$response = $this->rest(
			'GET',
			'/wp/v2/docs/search',
			[
				'query' => '',
				'in'    => $this->docs['PUB'],
			]
		);

		$this->assertSame( $this->ids_of( 'PUB', 'PUB_S' ), $this->rest_ids( $response ) );
	}

	/**
	 * Invariant 5.
	 */
	public function test_low_roles_cannot_find_hidden_docs_through_docs_search() {
		foreach ( $this->low_roles as $role ) {
			$this->act_as( $role );

			$this->assertSame( [], $this->rest_ids( $this->rest( 'GET', '/wp/v2/docs/search', [ 'query' => 'Secret' ] ) ), $role );
		}
	}

	/**
	 * Invariant 6.
	 */
	public function test_visitor_cannot_find_hidden_docs_through_core_search() {
		foreach ( [ 'docs', 'any' ] as $subtype ) {
			$response = $this->rest(
				'GET',
				'/wp/v2/search',
				[
					'subtype' => $subtype,
					'search'  => 'Secret',
				]
			);

			$this->assertSame( [], $this->rest_ids( $response ), $subtype );
		}
	}

	/**
	 * Invariant 6.
	 */
	public function test_visitor_cannot_fetch_hidden_docs_through_core_search_include() {
		$response = $this->rest(
			'GET',
			'/wp/v2/search',
			[
				'subtype' => 'docs',
				'include' => $this->ids_of( 'S_hidden', 'A_hidden', 'S_hidden_draft' ),
			]
		);

		$this->assertSame( [], $this->rest_ids( $response ) );
	}

	/**
	 * Invariant 6.
	 */
	public function test_core_search_still_returns_visible_docs() {
		$response = $this->rest(
			'GET',
			'/wp/v2/search',
			[
				'subtype' => 'docs',
				'search'  => 'Public',
			]
		);

		$this->assertSame( $this->ids_of( 'PUB', 'PUB_S' ), $this->rest_ids( $response ) );
	}

	/**
	 * Invariant 13.
	 */
	public function test_contributors_route_lists_readable_docs_and_display_names_only() {
		$user = self::factory()->user->create(
			[
				'user_login'   => 'secretlogin',
				'display_name' => 'Shown Name',
			]
		);

		$this->make_doc( 'DRAFT', 'draft' );
		$this->make_vendor_doc();

		foreach ( [ 'PUB', 'DRAFT', 'S_hidden', 'S_hidden_draft', 'V', 'P_priv' ] as $name ) {
			update_post_meta( $this->docs[ $name ], 'wedocs_contributors', [ $user ] );
		}

		$response = $this->rest( 'GET', '/wp/v2/docs/contributors' );
		$result   = $this->rest_result( $response );

		$this->assertSame( 200, $result['status'] );
		$this->assertSame( [ $this->docs['PUB'] ], array_keys( $result['data'] ) );
		$this->assertSame( 'Shown Name', $result['data'][ $this->docs['PUB'] ][ $user ]['name'] );
		$this->assertSame( [ 'name', 'src' ], array_keys( $result['data'][ $this->docs['PUB'] ][ $user ] ) );
		$this->assertStringNotContainsString( 'secretlogin', $result['text'] );
	}

	/**
	 * Invariant 13. The route leaves vendor docs out by itself, also for a
	 * caller the front-end exclusion does not apply to.
	 */
	public function test_contributors_route_leaves_vendor_docs_out_for_callers_with_edit_docs() {
		$user = self::factory()->user->create();

		$this->make_vendor_doc();

		foreach ( [ 'PUB', 'V' ] as $name ) {
			update_post_meta( $this->docs[ $name ], 'wedocs_contributors', [ $user ] );
		}

		foreach ( [ 'editor', 'administrator' ] as $role ) {
			$this->act_as( $role );

			$result = $this->rest_result( $this->rest( 'GET', '/wp/v2/docs/contributors' ) );

			$this->assertSame( 200, $result['status'], $role );
			$this->assertSame( [ $this->docs['PUB'] ], array_keys( $result['data'] ), $role );
		}
	}

	/**
	 * Invariant 14.
	 */
	public function test_callers_who_cannot_edit_get_no_raw_fields_and_no_locked_body_from_search() {
		$this->make_password_doc();

		foreach ( array_merge( [ 'guest' ], $this->low_roles ) as $role ) {
			$this->act_as( $role );

			// An empty query lists every doc: WordPress leaves locked posts out
			// of a visitor's word search, which would prove nothing here.
			$response = $this->rest(
				'GET',
				'/wp/v2/docs/search',
				[
					'query'    => '',
					'context'  => 'edit',
					'per_page' => 100,
				]
			);
			$result   = $this->rest_result( $response );
			$locked   = wp_list_filter( $result['data'], [ 'id' => $this->docs['PW'] ] );

			$this->assertCount( 1, $locked, $role );

			foreach ( $result['data'] as $item ) {
				$this->assertArrayNotHasKey( 'raw', $item['title'], $role );
				$this->assertArrayNotHasKey( 'raw', $item['content'], $role );
			}

			$this->assertSame( '', reset( $locked )['content']['rendered'], $role );
			$this->assertStringNotContainsString( 'PW_BODY', $result['text'], $role );
			$this->assertStringNotContainsString( 'pw123', $result['text'], $role );
		}
	}

	/**
	 * Invariant 14.
	 */
	public function test_callers_who_cannot_edit_get_no_locked_body_from_the_parents_route() {
		$this->make_password_doc();

		foreach ( array_merge( [ 'guest' ], $this->low_roles ) as $role ) {
			$this->act_as( $role );

			$response = $this->rest( 'GET', '/wp/v2/docs/' . $this->docs['PW'] . '/parents', [ 'context' => 'edit' ] );
			$result   = $this->rest_result( $response );

			$this->assertSame( [ $this->docs['PW'] ], $this->rest_ids( $response ), $role );
			$this->assertArrayNotHasKey( 'raw', $result['data'][0]['content'], $role );
			$this->assertSame( '', $result['data'][0]['content']['rendered'], $role );
			$this->assertStringNotContainsString( 'PW_BODY', $result['text'], $role );
		}
	}

	/**
	 * Invariant 14.
	 */
	public function test_editor_gets_raw_fields_from_search_in_edit_context() {
		$this->make_password_doc();
		$this->act_as( 'editor' );

		$response = $this->rest(
			'GET',
			'/wp/v2/docs/search',
			[
				'query'   => 'Locked',
				'context' => 'edit',
			]
		);

		$this->assertSame( 'PW_BODY', $response->get_data()[0]['content']['raw'] );
		$this->assertSame( 'Locked', $response->get_data()[0]['title']['raw'] );
	}

	/**
	 * Invariant 14.
	 */
	public function test_search_refuses_an_unknown_context() {
		$result = $this->rest_result(
			$this->rest(
				'GET',
				'/wp/v2/docs/search',
				[
					'query'   => 'Locked',
					'context' => 'bogus',
				]
			)
		);

		$this->assertSame( 400, $result['status'] );
		$this->assertSame( 'rest_invalid_param', $result['code'] );
	}

	/**
	 * Docs in every state a summary must not leak from, each with a stored summary.
	 *
	 * @return string[] Fixture names.
	 */
	private function make_docs_with_summaries() {
		$this->make_doc( 'DRAFT', 'draft' );
		$this->make_doc( 'PENDING', 'pending' );
		$this->make_doc( 'FUTURE', 'future', 0, [ 'post_date' => gmdate( 'Y-m-d H:i:s', time() + WEEK_IN_SECONDS ) ] );
		$this->make_doc( 'TRASHED', 'publish' );
		$this->make_password_doc();

		$names = [ 'DRAFT', 'PENDING', 'FUTURE', 'TRASHED', 'P_priv', 'PW', 'PUB' ];

		foreach ( $names as $name ) {
			update_post_meta( $this->docs[ $name ], '_wedocs_ai_summary', 'SUMMARY_X' );
		}

		wp_trash_post( $this->docs['TRASHED'] );

		return array_diff( $names, [ 'PUB' ] );
	}

	/**
	 * Invariant 15.
	 */
	public function test_callers_who_cannot_edit_do_not_get_the_summary_of_an_unreadable_doc() {
		$unreadable = $this->make_docs_with_summaries();

		foreach ( array_merge( [ 'guest' ], $this->low_roles ) as $role ) {
			$this->act_as( $role );

			foreach ( $unreadable as $name ) {
				$result = $this->rest_result( $this->rest( 'GET', '/wp/v2/docs/' . $this->docs[ $name ] . '/ai-summary' ) );

				$this->assertSame( 404, $result['status'], "$role $name" );
				$this->assertSame( 'wedocs_invalid_doc', $result['code'], "$role $name" );
				$this->assertStringNotContainsString( 'SUMMARY_X', $result['text'], "$role $name" );
			}
		}
	}

	/**
	 * Invariant 15.
	 */
	public function test_anyone_gets_the_summary_of_a_published_unlocked_doc() {
		$this->make_docs_with_summaries();

		foreach ( [ 'guest', 'subscriber' ] as $role ) {
			$this->act_as( $role );

			$response = $this->rest( 'GET', '/wp/v2/docs/' . $this->docs['PUB'] . '/ai-summary' );

			$this->assertSame( 200, $response->get_status(), $role );
			$this->assertSame( 'SUMMARY_X', $response->get_data()['summary'], $role );
		}
	}

	/**
	 * Invariant 15.
	 */
	public function test_editor_gets_the_summary_of_a_draft_doc() {
		$this->make_docs_with_summaries();
		$this->act_as( 'editor' );

		$response = $this->rest( 'GET', '/wp/v2/docs/' . $this->docs['DRAFT'] . '/ai-summary' );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( 'SUMMARY_X', $response->get_data()['summary'] );
	}

	/**
	 * Invariant 15.
	 */
	public function test_summary_route_does_not_serve_other_post_types() {
		$page = self::factory()->post->create( [ 'post_type' => 'page' ] );
		update_post_meta( $page, '_wedocs_ai_summary', 'SUMMARY_X' );

		foreach ( [ 'guest', 'administrator' ] as $role ) {
			$this->act_as( $role );

			$result = $this->rest_result( $this->rest( 'GET', "/wp/v2/docs/{$page}/ai-summary" ) );

			$this->assertSame( 404, $result['status'], $role );
			$this->assertStringNotContainsString( 'SUMMARY_X', $result['text'], $role );
		}
	}

	/**
	 * Routes of the admin doc tree, which holds unpublished docs.
	 *
	 * @return array[] Route and query parameters.
	 */
	private function admin_tree_requests() {
		return [
			[ '/wp/v2/docs/listing', [] ],
			[ '/wp/v2/docs/children', [ 'parent' => [ $this->docs['P_priv'], $this->docs['P_draft'] ] ] ],
		];
	}

	/**
	 * Invariant 28.
	 */
	public function test_callers_without_a_docs_capability_cannot_read_the_admin_doc_tree() {
		foreach ( array_merge( [ 'guest' ], $this->low_roles ) as $role ) {
			$this->act_as( $role );

			foreach ( $this->admin_tree_requests() as $request ) {
				$response = $this->rest( 'GET', $request[0], $request[1] );

				$this->assertRestRefused( $response, 'wedocs_permission_failure' );
				$this->assertStringNotContainsString( 'Secret', $this->rest_result( $response )['text'], "$role {$request[0]}" );
			}
		}
	}

	/**
	 * Invariant 28.
	 */
	public function test_editor_and_administrator_read_the_admin_doc_tree_with_unpublished_docs() {
		foreach ( [ 'editor', 'administrator' ] as $role ) {
			$this->act_as( $role );

			foreach ( $this->admin_tree_requests() as $request ) {
				$result = $this->rest_result( $this->rest( 'GET', $request[0], $request[1] ) );

				$this->assertSame( 200, $result['status'], "$role {$request[0]}" );
			}

			$listing = $this->rest_result( $this->rest( 'GET', '/wp/v2/docs/listing' ) )['text'];
			$this->assertStringContainsString( '"id":' . $this->docs['P_priv'] . ',', $listing, $role );
			$this->assertStringContainsString( '"id":' . $this->docs['P_draft'] . ',', $listing, $role );

			$children = $this->rest_result( $this->rest( 'GET', '/wp/v2/docs/children', [ 'parent' => [ $this->docs['P_priv'] ] ] ) )['text'];
			$this->assertStringContainsString( 'Secret section', $children, $role );
		}
	}
}
