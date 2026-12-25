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

			foreach ( [ "/wp/V2/DOCS/{$id}", "/WP/v2/Docs/{$id}" ] as $route ) {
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
}
