<?php
/**
 * Security regression tests: what a front-end request lets a caller read.
 *
 * Numbers in the test docblocks are the invariants of
 * docs/openspec/architecture-revamp/inventory/free-security.md.
 *
 * @package WeDocs
 */

/**
 * Dokan vendor docs stay out of the public docs queries.
 *
 * Covers the requests that load the front-end class: pages, feeds and REST.
 * An admin-ajax request does not load it; test-security-ajax.php reports that
 * difference for the Quick Search and the docs grid.
 */
class WeDocs_Security_Frontend_Test extends WeDocs_Security_TestCase {

	/**
	 * Roles that hold no docs capability.
	 *
	 * @var string[]
	 */
	private $low_roles = [ 'subscriber', 'contributor', 'author' ];

	/**
	 * A vendor doc with a section, and two public docs, all holding one word
	 * and one tag.
	 */
	public function set_up() {
		parent::set_up();

		$this->make_vendor_doc( 'V', [ 'post_content' => 'SHAREDWORD VENDOR_BODY' ] );
		$this->make_doc(
			'V_S',
			'publish',
			$this->docs['V'],
			[
				'post_title'   => 'Vendor section',
				'post_content' => 'SHAREDWORD VENDOR_SECTION_BODY',
			]
		);
		$this->make_doc(
			'PUB',
			'publish',
			0,
			[
				'post_title'   => 'Public doc',
				'post_content' => 'SHAREDWORD PUBLIC_BODY',
			]
		);
		// A doc that was a vendor doc once: the flag is stored as '0'.
		$this->make_doc(
			'EX',
			'publish',
			0,
			[
				'post_title'   => 'Cleared doc',
				'post_content' => 'SHAREDWORD FORMER_BODY',
			]
		);

		update_post_meta( $this->docs['V_S'], '_is_vendor_doc', '1' );
		update_post_meta( $this->docs['EX'], '_is_vendor_doc', '0' );

		foreach ( $this->docs as $id ) {
			wp_set_object_terms( $id, 'shared', 'doc_tag' );
		}
	}

	/**
	 * Public URLs whose main query can return docs.
	 *
	 * @return array[]
	 */
	public function data_public_urls() {
		return [
			'site search'          => [ '/?s=SHAREDWORD' ],
			'site search feed'     => [ '/?s=SHAREDWORD&feed=rss2' ],
			'docs search'          => [ '/?post_type=docs&s=SHAREDWORD' ],
			'docs list'            => [ '/?post_type=docs' ],
			'docs feed'            => [ '/?post_type=docs&feed=rss2' ],
			'doc_tag archive'      => [ '/?doc_tag=shared' ],
			'doc_tag archive feed' => [ '/?doc_tag=shared&feed=rss2' ],
		];
	}

	/**
	 * Invariant 22.
	 *
	 * @dataProvider data_public_urls
	 *
	 * @param string $url URL below the home URL.
	 */
	public function test_callers_without_edit_docs_do_not_get_vendor_docs_from_a_public_page_or_feed( $url ) {
		foreach ( array_merge( [ 'guest' ], $this->low_roles ) as $role ) {
			$this->act_as( $role );

			$this->assertSame( $this->ids_of( 'PUB', 'EX' ), $this->main_query_ids( home_url( $url ) ), $role );
		}
	}

	/**
	 * Invariant 22. Whoever manages docs sees them all.
	 *
	 * @dataProvider data_public_urls
	 *
	 * @param string $url URL below the home URL.
	 */
	public function test_callers_with_edit_docs_get_vendor_docs_from_a_public_page_or_feed( $url ) {
		foreach ( [ 'editor', 'administrator' ] as $role ) {
			$this->act_as( $role );

			$this->assertSame( $this->ids_of( 'V', 'V_S', 'PUB', 'EX' ), $this->main_query_ids( home_url( $url ) ), $role );
		}
	}

	/**
	 * Invariant 22. The page that is sent, not only the query behind it.
	 */
	public function test_search_results_page_shows_no_vendor_doc_to_callers_without_edit_docs() {
		foreach ( [ 'guest', 'subscriber' ] as $role ) {
			$this->act_as( $role );

			$page = $this->visit( home_url( '/?s=SHAREDWORD' ) );

			$this->assertSame( 200, $page['status'], $role );
			$this->assertStringContainsString( 'Public doc', $page['html'], $role );
			$this->assertStringNotContainsString( 'Vendor guide', $page['html'], $role );
			$this->assertStringNotContainsString( 'Vendor section', $page['html'], $role );
			$this->assertStringNotContainsString( 'VENDOR_', $page['html'], $role );
		}

		$this->act_as( 'editor' );

		$this->assertStringContainsString( 'Vendor guide', $this->visit( home_url( '/?s=SHAREDWORD' ) )['html'] );
	}

	/**
	 * Invariant 22. The permalink of a vendor doc is a docs query as well.
	 */
	public function test_callers_without_edit_docs_get_a_404_at_the_permalink_of_a_vendor_doc() {
		foreach ( [ 'V', 'V_S' ] as $name ) {
			foreach ( array_merge( [ 'guest' ], $this->low_roles ) as $role ) {
				$this->act_as( $role );

				$page = $this->visit( get_permalink( $this->docs[ $name ] ) );

				$this->assertSame( 404, $page['status'], "$role $name" );
				$this->assertStringNotContainsString( 'VENDOR_', $page['html'], "$role $name" );
			}
		}

		$this->act_as( 'editor' );

		$page = $this->visit( get_permalink( $this->docs['V'] ) );

		$this->assertSame( 200, $page['status'] );
		$this->assertStringContainsString( 'VENDOR_BODY', $page['html'] );
	}

	/**
	 * Queries a theme, a block or a widget runs while it builds a page: the
	 * arguments, the docs a caller without edit_docs gets, the docs a caller
	 * with edit_docs gets.
	 *
	 * @return array[]
	 */
	public function data_queries_that_can_return_docs() {
		$public = [ 'PUB', 'EX' ];
		$all    = [ 'V', 'V_S', 'PUB', 'EX' ];

		return [
			'docs'                => [ [ 'post_type' => 'docs' ], $public, $all ],
			'docs among others'   => [ [ 'post_type' => [ 'post', 'docs' ] ], $public, $all ],
			'any post type'       => [ [ 'post_type' => 'any' ], $public, $all ],
			'search in any type'  => [ [ 's' => 'SHAREDWORD' ], $public, $all ],
			'docs in a tag'       => [
				[
					'post_type' => 'docs',
					'tax_query' => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
						[
							'taxonomy' => 'doc_tag',
							'field'    => 'slug',
							'terms'    => 'shared',
						],
					],
				],
				$public,
				$all,
			],
			'own OR meta clauses' => [
				[
					'post_type'  => 'docs',
					'meta_query' => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
						'relation' => 'OR',
						[
							'key'   => '_is_vendor_doc',
							'value' => '1',
						],
						[
							'key'     => '_is_vendor_doc',
							'value'   => '1',
							'compare' => '!=',
						],
						[
							'key'     => '_is_vendor_doc',
							'compare' => 'NOT EXISTS',
						],
					],
				],
				$public,
				$all,
			],
			'only vendor docs'    => [
				[
					'post_type'  => 'docs',
					'meta_key'   => '_is_vendor_doc', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'meta_value' => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				],
				[],
				[ 'V', 'V_S' ],
			],
		];
	}

	/**
	 * Ids a query returns, sorted.
	 *
	 * @param array $args WP_Query arguments.
	 *
	 * @return int[]
	 */
	private function query_ids( $args ) {
		$this->start_new_request();

		$query = new WP_Query(
			array_merge(
				[
					'posts_per_page' => 50,
					'fields'         => 'ids',
				],
				$args
			)
		);

		$ids = array_map( 'intval', $query->posts );
		sort( $ids );

		return $ids;
	}

	/**
	 * Invariant 22. A query that brings its own meta clauses, joined by OR,
	 * does not get vendor docs through them.
	 *
	 * @dataProvider data_queries_that_can_return_docs
	 *
	 * @param array    $args    WP_Query arguments.
	 * @param string[] $without Docs a caller without edit_docs gets.
	 */
	public function test_callers_without_edit_docs_do_not_get_vendor_docs_from_a_query_on_a_page( $args, $without ) {
		foreach ( array_merge( [ 'guest' ], $this->low_roles ) as $role ) {
			$this->act_as( $role );

			$this->assertSame( $this->ids_of( ...$without ), $this->query_ids( $args ), $role );
		}
	}

	/**
	 * Invariant 22. The same queries for whoever manages docs.
	 *
	 * @dataProvider data_queries_that_can_return_docs
	 *
	 * @param array    $args    WP_Query arguments.
	 * @param string[] $without Docs a caller without edit_docs gets.
	 * @param string[] $with    Docs a caller with edit_docs gets.
	 */
	public function test_callers_with_edit_docs_get_vendor_docs_from_a_query_on_a_page( $args, $without, $with ) {
		foreach ( [ 'editor', 'administrator' ] as $role ) {
			$this->act_as( $role );

			$this->assertSame( $this->ids_of( ...$with ), $this->query_ids( $args ), $role );
		}
	}

	/**
	 * Invariant 22. The vendor dashboard asks for vendor docs by name; nothing
	 * else in a request sets that query variable.
	 */
	public function test_only_a_query_that_asks_for_vendor_docs_by_name_gets_them() {
		$this->assertSame(
			$this->ids_of( 'V', 'V_S', 'PUB', 'EX' ),
			$this->query_ids(
				[
					'post_type'                  => 'docs',
					'wedocs_include_vendor_docs' => true,
				]
			)
		);

		$_GET['wedocs_include_vendor_docs'] = '1';

		$found = $this->main_query_ids( home_url( '/?s=SHAREDWORD&wedocs_include_vendor_docs=1' ) );

		unset( $_GET['wedocs_include_vendor_docs'] );

		$this->assertSame( $this->ids_of( 'PUB', 'EX' ), $found );
	}

	/**
	 * Invariant 22. REST collections run the same docs queries.
	 */
	public function test_callers_without_edit_docs_do_not_get_vendor_docs_from_rest_collections() {
		$requests = [
			[ '/wp/v2/docs', [ 'per_page' => 50 ] ],
			[ '/wp/v2/docs', [ 'include' => $this->ids_of( 'V', 'V_S', 'PUB', 'EX' ) ] ],
			[ '/wp/v2/docs/search', [ 'query' => 'SHAREDWORD' ] ],
			[
				'/wp/v2/search',
				[
					'subtype' => 'docs',
					'search'  => 'SHAREDWORD',
				],
			],
			[
				'/wp/v2/search',
				[
					'subtype' => 'any',
					'search'  => 'SHAREDWORD',
				],
			],
		];

		foreach ( $requests as $request ) {
			foreach ( array_merge( [ 'guest' ], $this->low_roles ) as $role ) {
				$this->act_as( $role );

				$response = $this->rest( 'GET', $request[0], $request[1] );

				$this->assertSame( $this->ids_of( 'PUB', 'EX' ), $this->rest_ids( $response ), $role . ' ' . wp_json_encode( $request ) );
				$this->assertStringNotContainsString( 'Vendor', $this->rest_result( $response )['text'], $role . ' ' . wp_json_encode( $request ) );
			}

			$this->act_as( 'editor' );

			$this->assertSame( $this->ids_of( 'V', 'V_S', 'PUB', 'EX' ), $this->rest_ids( $this->rest( 'GET', $request[0], $request[1] ) ), 'editor ' . wp_json_encode( $request ) );
		}
	}
}
