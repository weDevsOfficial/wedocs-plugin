<?php
/**
 * Pages, feeds, the XML sitemap and REST keep the content of an unpublished
 * doc out of sight.
 *
 * Numbers in the test docblocks are the invariants of
 * docs/openspec/architecture-revamp/inventory/free-security.md.
 *
 * @package WeDocs
 */

/**
 * A section or article is published on its own, but the doc above it is not.
 *
 * Abstract, because the rules live in two places until the old class goes:
 * test-security-visibility-pages.php runs these tests on the site as it is,
 * test-service-doc-visibility.php on the service that takes over.
 */
abstract class WeDocs_Visibility_TestCase extends WeDocs_Security_TestCase {

	/**
	 * Callers who cannot read an unpublished doc of somebody else.
	 *
	 * @var string[]
	 */
	private $outsiders = [ 'guest', 'subscriber', 'contributor', 'author' ];

	/**
	 * Everything of the tree whose doc above it is not published.
	 *
	 * @var string[]
	 */
	private $hidden = [ 'S_hidden', 'A_hidden', 'S_hidden_draft' ];

	/**
	 * The tree of the inventory notes, every doc holding one word and one tag.
	 */
	public function set_up() {
		parent::set_up();

		$this->make_visibility_tree();

		foreach ( $this->docs as $name => $id ) {
			wp_update_post(
				[
					'ID'           => $id,
					'post_content' => 'SHAREDWORD ' . $name . '_BODY',
				]
			);
			wp_set_object_terms( $id, 'shared', 'doc_tag' );
		}
	}

	/**
	 * Unpublished states of the doc above.
	 *
	 * @return array[]
	 */
	public function data_unpublished_states() {
		return [
			'draft'     => [ 'draft' ],
			'pending'   => [ 'pending' ],
			'private'   => [ 'private' ],
			'scheduled' => [ 'future' ],
		];
	}

	/**
	 * Invariant 1.
	 *
	 * @dataProvider data_unpublished_states
	 *
	 * @param string $status Status of the doc above.
	 */
	public function test_a_section_or_article_under_an_unpublished_doc_answers_404( $status ) {
		// Without a slug on the doc above, the pages below it have no working
		// address for anybody. WordPress gives a draft none, and keeps the one
		// of a pending doc only when its author may publish.
		$this->act_as( 'administrator' );

		$args = [ 'post_name' => 'root-doc' ];

		if ( 'future' === $status ) {
			$args['post_date'] = '2099-01-01 00:00:00';
		}

		$root    = $this->make_doc( 'ROOT', $status, 0, $args );
		$section = $this->make_doc( 'SEC', 'publish', $root );
		$article = $this->make_doc( 'ART', 'publish', $section );

		$this->assertSame( $status, get_post_status( $root ) );

		foreach ( $this->outsiders as $role ) {
			$this->act_as( $role );

			foreach ( [ 'SEC', 'ART' ] as $name ) {
				$page = $this->visit( get_permalink( $this->docs[ $name ] ) );

				$this->assertSame( 404, $page['status'], "$role $name" );
				$this->assertStringNotContainsString( $name . '_BODY', $page['html'], "$role $name" );
			}
		}

		foreach ( [ 'editor', 'administrator' ] as $role ) {
			$this->act_as( $role );

			$page = $this->visit( get_permalink( $article ) );

			$this->assertSame( 200, $page['status'], $role );
			$this->assertStringContainsString( 'ART_BODY', $page['html'], $role );
		}
	}

	/**
	 * Invariant 1. Nothing was rewritten: publishing the doc brings its content back.
	 */
	public function test_publishing_the_doc_again_brings_its_content_back() {
		$this->assertSame( 404, $this->visit( get_permalink( $this->docs['A_hidden'] ) )['status'] );

		wp_publish_post( $this->docs['P_priv'] );

		foreach ( [ 'S_hidden', 'A_hidden' ] as $name ) {
			$page = $this->visit( get_permalink( $this->docs[ $name ] ) );

			$this->assertSame( 200, $page['status'], $name );
			$this->assertStringContainsString( $name . '_BODY', $page['html'], $name );
		}
	}

	/**
	 * Public URLs whose main query can return docs, and the docs a visitor gets.
	 *
	 * @return array[]
	 */
	public function data_public_lists() {
		return [
			'site search'           => [ '/?s=SHAREDWORD', '' ],
			'site search feed'      => [ '/?s=SHAREDWORD&feed=rss2', '' ],
			'search in a doc'       => [ '/?s=SHAREDWORD', 'P_priv' ],
			'search in a draft doc' => [ '/?s=SHAREDWORD', 'P_draft' ],
			'docs list'             => [ '/?post_type=docs', '' ],
			'docs feed'             => [ '/?post_type=docs&feed=rss2', '' ],
			'doc_tag archive'       => [ '/?doc_tag=shared', '' ],
			'doc_tag archive feed'  => [ '/?doc_tag=shared&feed=rss2', '' ],
		];
	}

	/**
	 * Invariant 7.
	 *
	 * @dataProvider data_public_lists
	 *
	 * @param string $url           URL below the home URL.
	 * @param string $search_in_doc Fixture the search is narrowed to, or ''.
	 */
	public function test_public_lists_and_feeds_leave_out_hidden_docs( $url, $search_in_doc ) {
		$expected = $search_in_doc ? [] : $this->ids_of( 'PUB', 'PUB_S' );

		if ( $search_in_doc ) {
			$_GET['search_in_doc'] = (string) $this->docs[ $search_in_doc ];
			$url                  .= '&search_in_doc=' . $this->docs[ $search_in_doc ];
		}

		try {
			foreach ( $this->outsiders as $role ) {
				$this->act_as( $role );

				$this->assertSame( $expected, $this->main_query_ids( home_url( $url ) ), $role );
			}
		} finally {
			unset( $_GET['search_in_doc'] );
		}
	}

	/**
	 * The RSS feed as it is printed for a URL.
	 *
	 * WordPress loads its feed template once per process, so the second feed of
	 * a test run would be empty; the template is loaded here instead.
	 *
	 * @param string $url URL.
	 *
	 * @return string
	 */
	private function feed( $url ) {
		$this->main_query_ids( $url );
		$this->assertTrue( is_feed(), $url );

		ob_start();

		try {
			require ABSPATH . WPINC . '/feed-rss2.php';
		} finally {
			$xml = ob_get_clean();
		}

		return $xml;
	}

	/**
	 * Invariant 7. The feed that is sent, not only the query behind it.
	 */
	public function test_feeds_hold_no_title_or_body_of_a_hidden_doc() {
		foreach ( [ '/?s=SHAREDWORD&feed=rss2', '/?post_type=docs&feed=rss2', '/?doc_tag=shared&feed=rss2' ] as $url ) {
			$xml = $this->feed( home_url( $url ) );

			$this->assertStringContainsString( '<rss', $xml, $url );
			$this->assertStringContainsString( 'Public section', $xml, $url );
			$this->assertStringNotContainsString( 'Secret', $xml, $url );
			$this->assertStringNotContainsString( 'hidden', $xml, $url );
			$this->assertStringNotContainsString( 'P_priv', $xml, $url );
			$this->assertStringNotContainsString( 'P_draft', $xml, $url );
		}
	}

	/**
	 * Invariant 7. Whoever can read the doc above still finds what is below it.
	 */
	public function test_an_editor_finds_the_content_of_an_unpublished_doc_by_search() {
		$this->act_as( 'editor' );

		$found = $this->main_query_ids( home_url( '/?s=SHAREDWORD' ) );

		foreach ( $this->hidden as $name ) {
			$this->assertContains( $this->docs[ $name ], $found, $name );
		}
	}

	/**
	 * The docs sitemap as it is printed for the current user.
	 *
	 * @return string
	 */
	private function docs_sitemap() {
		$this->start_new_request();

		// What WP_Sitemaps::render_sitemaps() does for wp-sitemap-posts-docs-1.xml, without its exit.
		$sitemaps = wp_sitemaps_get_server();
		$urls     = $sitemaps->registry->get_provider( 'posts' )->get_url_list( 1, 'docs' );

		return (string) $sitemaps->renderer->get_sitemap_xml( $urls );
	}

	/**
	 * Invariant 8. Judged for a visitor, whoever asks.
	 */
	public function test_the_docs_sitemap_leaves_out_hidden_docs_for_every_caller() {
		foreach ( [ 'guest', 'subscriber', 'editor', 'administrator' ] as $role ) {
			$this->act_as( $role );

			$xml = $this->docs_sitemap();

			foreach ( [ 'PUB', 'PUB_S' ] as $name ) {
				$this->assertStringContainsString( '<loc>' . esc_xml( get_permalink( $this->docs[ $name ] ) ) . '</loc>', $xml, "$role $name" );
			}

			foreach ( array_merge( [ 'P_priv', 'P_draft' ], $this->hidden ) as $name ) {
				$this->assertStringNotContainsString( '<loc>' . esc_xml( get_permalink( $this->docs[ $name ] ) ) . '</loc>', $xml, "$role $name" );
			}
		}
	}

	/**
	 * Invariant 8. The rule is about docs only.
	 */
	public function test_the_sitemap_of_another_post_type_is_left_alone() {
		$args = [ 'post_type' => 'page' ];

		$this->assertSame( $args, apply_filters( 'wp_sitemaps_posts_query_args', $args, 'page' ) );
	}

	/**
	 * Invariants 2, 3 and 6: REST collections, single reads and the core search.
	 */
	public function test_rest_reads_leave_out_hidden_docs() {
		$hidden = $this->ids_of( ...$this->hidden );

		foreach ( $this->outsiders as $role ) {
			$this->act_as( $role );

			$this->assertSame( $this->ids_of( 'PUB', 'PUB_S' ), $this->rest_ids( $this->rest( 'GET', '/wp/v2/docs' ) ), $role );
			$this->assertSame( [], $this->rest_ids( $this->rest( 'GET', '/wp/v2/docs', [ 'include' => $hidden ] ) ), $role );
			$this->assertSame( [], $this->rest_ids( $this->rest( 'GET', '/wp/v2/search', [ 'subtype' => 'docs', 'search' => 'Secret' ] ) ), $role );
			$this->assertSame( [], $this->rest_ids( $this->rest( 'GET', '/wp/v2/search', [ 'search' => 'Secret' ] ) ), $role );

			foreach ( $hidden as $id ) {
				foreach ( [ "/wp/v2/docs/$id", "/wp/v2/docs/$id/parents", "/wp/V2/DOCS/$id" ] as $route ) {
					$this->assertRestRefused( $this->rest( 'GET', $route ), 'rest_forbidden' );
				}
			}

			$this->assertSame( 200, $this->rest( 'GET', '/wp/v2/docs/' . $this->docs['PUB_S'] )->get_status(), $role );
		}

		$this->act_as( 'editor' );
		$this->assertSame( 200, $this->rest( 'GET', '/wp/v2/docs/' . $this->docs['A_hidden'] )->get_status() );
	}
}
