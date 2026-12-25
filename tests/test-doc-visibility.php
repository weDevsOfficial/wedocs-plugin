<?php

/**
 * Class DocVisibilityTest
 *
 * @package WeDocs
 */

use WeDevs\WeDocs\Services\DocVisibility;

/**
 * Sections and articles of an unpublished doc must stay hidden from visitors
 * on every route that lists or searches docs.
 *
 * @see https://github.com/weDevsOfficial/wedocs-plugin/issues/414
 */
class DocVisibilityTest extends WP_UnitTestCase {

	/**
	 * Doc ids, by role in the tree.
	 *
	 * @var array<string, int>
	 */
	private $ids = [];

	/**
	 * Build the doc tree and start as a logged-out visitor.
	 */
	public function set_up() {
		parent::set_up();

		$private = $this->create_doc( 'Private Parent', 'private', 0, 'PARENT_PRIVATE_BODY' );
		$draft   = $this->create_doc( 'Draft Parent', 'draft', 0, 'PARENT_DRAFT_BODY' );
		$public  = $this->create_doc( 'Public Doc', 'publish', 0, 'PUBLIC_BODY' );
		$section = $this->create_doc( 'Secret Section under private', 'publish', $private, 'SECRET_BODY_C1' );

		$this->ids = [
			'private_parent'  => $private,
			'draft_parent'    => $draft,
			'public_parent'   => $public,
			'hidden_section'  => $section,
			'hidden_section2' => $this->create_doc( 'Secret Section under draft', 'publish', $draft, 'SECRET_BODY_C2' ),
			'hidden_article'  => $this->create_doc( 'Secret Article grandchild', 'publish', $section, 'SECRET_BODY_G1' ),
			'public_section'  => $this->create_doc( 'Public Section', 'publish', $public, 'PUBLIC_SECTION_BODY' ),
		];

		global $wp_rest_server;
		$wp_rest_server = new WP_REST_Server();
		do_action( 'rest_api_init', $wp_rest_server );

		wp_set_current_user( 0 );
		$this->reset_hidden_cache();
	}

	/**
	 * Drop the REST server and the per-request cache.
	 */
	public function tear_down() {
		global $wp_rest_server;
		$wp_rest_server = null;

		$this->reset_hidden_cache();

		parent::tear_down();
	}

	/**
	 * Create a doc.
	 *
	 * @param string $title   Title.
	 * @param string $status  Post status.
	 * @param int    $parent  Parent doc id.
	 * @param string $content Content.
	 *
	 * @return int
	 */
	private function create_doc( $title, $status, $parent, $content ) {
		return self::factory()->post->create(
			[
				'post_type'    => 'docs',
				'post_title'   => $title,
				'post_status'  => $status,
				'post_parent'  => $parent,
				'post_content' => $content,
			]
		);
	}

	/**
	 * DocVisibility keeps the hidden ids of a user until a post changes.
	 */
	private function reset_hidden_cache() {
		wp_cache_set_posts_last_changed();
	}

	/**
	 * Ids of the three published docs that sit under an unpublished doc.
	 *
	 * @return int[]
	 */
	private function hidden_ids() {
		return [ $this->ids['hidden_section'], $this->ids['hidden_section2'], $this->ids['hidden_article'] ];
	}

	/**
	 * Ids returned by a REST GET request.
	 *
	 * @param string $route  Route.
	 * @param array  $params Query parameters.
	 *
	 * @return int[]
	 */
	private function rest_ids( $route, $params = [] ) {
		$request = new WP_REST_Request( 'GET', $route );
		$request->set_query_params( $params );

		$response = rest_get_server()->dispatch( $request );

		$this->assertSame( 200, $response->get_status() );

		$ids = array_map( 'intval', wp_list_pluck( $response->get_data(), 'id' ) );
		sort( $ids );

		return $ids;
	}

	/**
	 * Ids found by the front-end main query for a URL.
	 *
	 * @param string $url URL.
	 *
	 * @return int[]
	 */
	private function main_query_ids( $url ) {
		$this->go_to( $url );

		$ids = array_map( 'intval', wp_list_pluck( $GLOBALS['wp_query']->posts, 'ID' ) );
		sort( $ids );

		return $ids;
	}

	/**
	 * The tree is hidden as expected before any route is tried.
	 */
	public function test_hidden_ids_cover_descendants_of_unpublished_docs() {
		$hidden = wedocs_get_container()->get( DocVisibility::class )->hidden_ids();
		sort( $hidden );

		$this->assertSame( $this->hidden_ids(), $hidden );
	}

	/**
	 * The plain collection never listed hidden docs.
	 */
	public function test_docs_collection_lists_public_docs_only() {
		$this->assertSame(
			[ $this->ids['public_parent'], $this->ids['public_section'] ],
			$this->rest_ids( '/wp/v2/docs', [ 'per_page' => 50 ] )
		);
	}

	/**
	 * `include` sets post__in, which made WP_Query drop post__not_in.
	 */
	public function test_docs_include_does_not_return_hidden_docs() {
		$this->assertSame( [], $this->rest_ids( '/wp/v2/docs', [ 'include' => $this->hidden_ids() ] ) );
	}

	/**
	 * Visible docs asked for next to hidden ones are still returned.
	 */
	public function test_docs_include_keeps_visible_docs() {
		$include = array_merge( $this->hidden_ids(), [ $this->ids['public_section'] ] );

		$this->assertSame( [ $this->ids['public_section'] ], $this->rest_ids( '/wp/v2/docs', [ 'include' => $include ] ) );
	}

	/**
	 * The plugin's own search, narrowed to an unpublished doc.
	 */
	public function test_docs_search_in_hidden_parent_returns_nothing() {
		$this->assertSame(
			[],
			$this->rest_ids(
				'/wp/v2/docs/search',
				[
					'query' => '',
					'in'    => $this->ids['private_parent'],
				]
			)
		);

		$this->assertSame(
			[],
			$this->rest_ids(
				'/wp/v2/docs/search',
				[
					'query' => '',
					'in'    => $this->ids['draft_parent'],
				]
			)
		);
	}

	/**
	 * The plugin's own search, narrowed to a published doc, still works.
	 */
	public function test_docs_search_in_public_parent_returns_its_docs() {
		$this->assertSame(
			[ $this->ids['public_parent'], $this->ids['public_section'] ],
			$this->rest_ids(
				'/wp/v2/docs/search',
				[
					'query' => '',
					'in'    => $this->ids['public_parent'],
				]
			)
		);
	}

	/**
	 * The plugin's own search across all docs.
	 */
	public function test_docs_search_by_word_does_not_return_hidden_docs() {
		$this->assertSame( [], $this->rest_ids( '/wp/v2/docs/search', [ 'query' => 'SECRET_BODY' ] ) );
	}

	/**
	 * The core search endpoint was not filtered at all.
	 */
	public function test_core_search_does_not_return_hidden_docs() {
		$params = [
			'subtype' => 'docs',
			'search'  => 'Secret',
		];

		$this->assertSame( [], $this->rest_ids( '/wp/v2/search', $params ) );
	}

	/**
	 * The core search endpoint takes `include` too.
	 */
	public function test_core_search_include_does_not_return_hidden_docs() {
		$params = [
			'subtype' => 'docs',
			'include' => $this->hidden_ids(),
		];

		$this->assertSame( [], $this->rest_ids( '/wp/v2/search', $params ) );
	}

	/**
	 * The core search endpoint still finds visible docs.
	 */
	public function test_core_search_returns_visible_docs() {
		$params = [
			'subtype' => 'docs',
			'search'  => 'Public',
		];

		$this->assertSame(
			[ $this->ids['public_parent'], $this->ids['public_section'] ],
			$this->rest_ids( '/wp/v2/search', $params )
		);
	}

	/**
	 * Front-end search results.
	 */
	public function test_front_end_search_does_not_return_hidden_docs() {
		$this->assertSame( [], $this->main_query_ids( home_url( '/?s=SECRET_BODY' ) ) );
	}

	/**
	 * Front-end search narrowed to one doc sets post__in.
	 */
	public function test_front_end_search_in_hidden_doc_returns_nothing() {
		$_GET['search_in_doc'] = (string) $this->ids['private_parent'];

		$found = $this->main_query_ids( home_url( '/?s=SECRET_BODY&search_in_doc=' . $this->ids['private_parent'] ) );

		unset( $_GET['search_in_doc'] );

		$this->assertSame( [], $found );
	}

	/**
	 * Front-end search still finds visible docs.
	 */
	public function test_front_end_search_returns_visible_docs() {
		$this->assertSame(
			[ $this->ids['public_section'] ],
			$this->main_query_ids( home_url( '/?s=PUBLIC_SECTION_BODY' ) )
		);
	}

	/**
	 * The docs feed lists public docs only.
	 */
	public function test_docs_feed_lists_public_docs_only() {
		$this->assertSame(
			[ $this->ids['public_parent'], $this->ids['public_section'] ],
			$this->main_query_ids( home_url( '/?feed=rss2&post_type=docs' ) )
		);
	}

	/**
	 * A user who can read the unpublished docs keeps seeing what is under them.
	 */
	public function test_user_who_can_read_the_parent_still_gets_its_docs() {
		$user = self::factory()->user->create_and_get( [ 'role' => 'editor' ] );

		// Roles get the docs capabilities on activation, which the test suite skips.
		foreach ( [ 'edit_docs', 'edit_others_docs', 'read_private_docs' ] as $cap ) {
			$user->add_cap( $cap );
		}

		wp_set_current_user( $user->ID );
		$this->reset_hidden_cache();

		$this->assertSame( [], wedocs_get_container()->get( DocVisibility::class )->hidden_ids() );
		$this->assertSame( $this->hidden_ids(), $this->rest_ids( '/wp/v2/docs', [ 'include' => $this->hidden_ids() ] ) );
	}

	/**
	 * A post__in left empty would lift the restriction, so it matches nothing instead.
	 */
	public function test_restrict_query_args_never_empties_post__in() {
		$args = wedocs_get_container()->get( DocVisibility::class )->restrict_query_args( [ 'post__in' => $this->hidden_ids() ] );

		$this->assertSame( [ 0 ], $args['post__in'] );
	}

	/**
	 * Hidden ids leave post__in and join post__not_in; other ids are kept.
	 */
	public function test_restrict_query_args_filters_both_lists() {
		$args = wedocs_get_container()->get( DocVisibility::class )->restrict_query_args(
			[
				'post__in'     => array_merge( $this->hidden_ids(), [ $this->ids['public_section'] ] ),
				'post__not_in' => [ 999999 ],
			]
		);

		$this->assertSame( [ $this->ids['public_section'] ], $args['post__in'] );
		$this->assertContains( 999999, $args['post__not_in'] );

		foreach ( $this->hidden_ids() as $hidden_id ) {
			$this->assertContains( $hidden_id, $args['post__not_in'] );
		}
	}

	/**
	 * A query without post__in gets none added.
	 */
	public function test_restrict_query_args_leaves_post__in_unset() {
		$args = wedocs_get_container()->get( DocVisibility::class )->restrict_query_args( [ 's' => 'word' ] );

		$this->assertArrayNotHasKey( 'post__in', $args );
	}

	/**
	 * Nothing is touched while no doc is hidden.
	 */
	public function test_restrict_query_args_is_a_no_op_without_hidden_docs() {
		wp_publish_post( $this->ids['private_parent'] );
		wp_publish_post( $this->ids['draft_parent'] );
		$this->reset_hidden_cache();

		$args = [ 'post__in' => $this->hidden_ids() ];

		$this->assertSame( $args, wedocs_get_container()->get( DocVisibility::class )->restrict_query_args( $args ) );
	}
}
