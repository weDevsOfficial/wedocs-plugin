<?php
/**
 * The visibility service: its hooks and what it answers.
 *
 * @package WeDocs
 */

require_once __DIR__ . '/support/class-wedocs-visibility-testcase.php';

use WeDevs\WeDocs\Services\DocVisibility;

/**
 * The rules themselves are tested page by page in test-doc-visibility.php and
 * the security tests; here is what those cannot see.
 */
class WeDocs_Service_Doc_Visibility_Test extends WeDocs_Visibility_TestCase {

	/**
	 * The service.
	 *
	 * @var DocVisibility
	 */
	private $service;

	/**
	 * Take the service the plugin runs with.
	 */
	public function set_up() {
		parent::set_up();

		$this->service = wedocs_get_container()->get( DocVisibility::class );
	}

	/**
	 * After Frontend::docs_search_filter(), which narrows a search with post__in.
	 */
	public function test_the_rules_hang_on_every_way_to_a_doc() {
		$this->assertSame( 1, has_action( 'template_redirect', [ $this->service, 'hide_single_doc' ] ) );
		$this->assertSame( 10, has_filter( 'rest_docs_query', [ $this->service, 'exclude_from_rest_query' ] ) );
		$this->assertSame( 10, has_filter( 'rest_post_search_query', [ $this->service, 'exclude_from_rest_search' ] ) );
		$this->assertSame( 20, has_action( 'pre_get_posts', [ $this->service, 'exclude_from_main_query' ] ) );
		$this->assertSame( 10, has_filter( 'wp_sitemaps_posts_query_args', [ $this->service, 'exclude_from_sitemap' ] ) );
		$this->assertSame( 10, has_filter( 'rest_request_before_callbacks', [ $this->service, 'guard_rest_item' ] ) );
	}

	/**
	 * Frontend takes vendor docs out of the queries of a visitor, and so once
	 * out of the search for unpublished docs: what was published below a
	 * private vendor doc could be read, over REST with its whole content.
	 */
	public function test_what_is_below_a_private_vendor_doc_is_hidden_from_a_visitor() {
		$root    = $this->make_doc( 'PV', 'private' );
		$section = $this->make_doc( 'PV_S', 'publish', $root, [ 'post_content' => 'Secret of the vendors' ] );

		update_post_meta( $root, '_is_vendor_doc', '1' );
		delete_post_meta( $section, '_is_vendor_doc' );
		$this->act_as( 'guest' );

		$result = $this->rest_result( $this->rest( 'GET', '/wp/v2/docs/' . $section ) );

		$this->assertSame( 401, $result['status'] );
		$this->assertStringNotContainsString( 'Secret of the vendors', $result['text'] );
		$this->assertStringNotContainsString( 'Secret of the vendors', $this->rest_result( $this->rest( 'GET', '/wp/v2/docs' ) )['text'] );
	}

	/**
	 * Requests that could show a vendor doc, or the article below it that has no flag of its own.
	 *
	 * @return array[]
	 */
	public function data_ways_to_a_vendor_doc() {
		return [
			'the doc'            => [ '/wp/v2/docs/%1$d', [] ],
			'its article'        => [ '/wp/v2/docs/%2$d', [] ],
			'the article, twice' => [ '/WP/v2/DOCS/%2$d', [] ],
			'list'               => [ '/wp/v2/docs', [ 'per_page' => 100 ] ],
			'list by id'         => [ '/wp/v2/docs', [ 'include' => '%1$d,%2$d' ] ],
			'list by parent'     => [ '/wp/v2/docs', [ 'parent' => '%1$d' ] ],
			'list by slug'       => [ '/wp/v2/docs', [ 'slug' => 'vendor-article' ] ],
			'search of WordPress' => [ '/wp/v2/search', [ 'search' => 'VENDORTEXT', 'subtype' => 'docs' ] ],
			'search of weDocs'   => [ '/wedocs/v1/search', [ 'query' => 'VENDORTEXT' ] ],
			'quick search'       => [ '/wedocs/v1/search/quick', [ 'query' => 'VENDORTEXT' ] ],
			'comments'           => [ '/wp/v2/comments', [ 'post' => '%2$d' ] ],
			'all comments'       => [ '/wp/v2/comments', [] ],
			'one comment'        => [ '/wp/v2/comments/%3$d', [] ],
			'oembed'             => [ '/oembed/1.0/embed', [ 'url' => 'PERMALINK' ] ],
		];
	}

	/**
	 * A doc for Dokan vendors, and what is below it, is for vendors and for who works on the docs.
	 *
	 * @dataProvider data_ways_to_a_vendor_doc
	 *
	 * @param string $path   Route.
	 * @param array  $params Parameters.
	 */
	public function test_a_vendor_doc_is_not_shown_to_other_readers( $path, $params ) {
		$root    = $this->make_vendor_doc( 'V', [ 'post_content' => 'VENDORTEXT of the doc', 'post_title' => 'VENDORTEXT guide' ] );
		$article = $this->make_doc( 'V_A', 'publish', $root, [ 'post_content' => 'VENDORTEXT of the article', 'post_title' => 'VENDORTEXT article', 'post_name' => 'vendor-article' ] );

		delete_post_meta( $article, '_is_vendor_doc' );
		$comment = self::factory()->comment->create( [ 'comment_post_ID' => $article, 'comment_content' => 'VENDORTEXT of a comment' ] );

		$params = array_map( fn( $value ) => 'PERMALINK' === $value ? get_permalink( $article ) : ( is_string( $value ) ? sprintf( $value, $root, $article ) : $value ), $params );

		foreach ( [ 'guest', 'subscriber', 'author' ] as $role ) {
			$this->act_as( $role );
			$this->assertStringNotContainsString( 'VENDORTEXT', $this->rest_result( $this->rest( 'GET', sprintf( $path, $root, $article, $comment ), $params ) )['text'], $role );
		}
	}

	/**
	 * The feed with the comments of the whole site keeps the others.
	 */
	public function test_the_comments_feed_leaves_out_comments_on_hidden_docs() {
		$article = $this->make_doc( 'V_A', 'publish', $this->make_vendor_doc() );
		self::factory()->comment->create( [ 'comment_post_ID' => $article, 'comment_content' => 'VENDORTEXT' ] );
		self::factory()->comment->create( [ 'comment_post_ID' => $this->docs['S_hidden'], 'comment_content' => 'DRAFTTEXT' ] );
		self::factory()->comment->create( [ 'comment_post_ID' => self::factory()->post->create(), 'comment_content' => 'OPENTEXT' ] );
		$this->act_as( 'guest' );
		$this->go_to( '/?feed=comments-rss2' );

		$this->assertSame( [ 'OPENTEXT' ], wp_list_pluck( $GLOBALS['wp_query']->comments, 'comment_content' ) );
	}

	/**
	 * Vendors, and who works on the docs, still read them.
	 */
	public function test_a_vendor_doc_is_open_to_vendors_and_editors() {
		$root    = $this->make_vendor_doc();
		$article = $this->make_doc( 'V_A', 'publish', $root, [ 'post_content' => 'VENDORTEXT of the article' ] );
		$vendor  = get_userdata( $this->user_id( 'subscriber' ) );
		$vendor->add_cap( 'dokandar' );

		foreach ( [ 'subscriber', 'editor', 'administrator' ] as $role ) {
			$this->act_as( $role );
			$result = $this->rest_result( $this->rest( 'GET', "/wp/v2/docs/$article" ) );

			$this->assertSame( 200, $result['status'], $role );
			$this->assertStringContainsString( 'VENDORTEXT', $result['text'], $role );
		}
	}

	/**
	 * A shop can let more people in, or fewer.
	 */
	public function test_a_filter_decides_who_reads_the_docs_of_vendors() {
		$article = $this->make_doc( 'V_A', 'publish', $this->make_vendor_doc(), [ 'post_content' => 'VENDORTEXT of the article' ] );
		$seen    = [];
		$filter  = function ( $can_read, $user_id ) use ( &$seen ) {
			$seen[ $user_id ] = $can_read;

			return ! $can_read;
		};
		add_filter( 'wedocs_can_read_vendor_docs', $filter, 10, 2 );

		$this->act_as( 'subscriber' );
		$this->assertStringContainsString( 'VENDORTEXT', $this->rest_result( $this->rest( 'GET', "/wp/v2/docs/$article" ) )['text'] );
		$this->assertSame( [ get_current_user_id() => false ], $seen );

		$this->act_as( 'administrator' );
		$this->assertStringNotContainsString( 'VENDORTEXT', $this->rest_result( $this->rest( 'GET', "/wp/v2/docs/$article" ) )['text'] );
	}

	/**
	 * Which docs are for vendors is told to who works on the docs, and to nobody else.
	 */
	public function test_only_who_works_on_the_docs_sees_the_flag_of_vendors() {
		$article = $this->make_doc( 'V_A', 'publish', $this->make_vendor_doc() );
		get_userdata( $this->user_id( 'subscriber' ) )->add_cap( 'dokandar' );

		foreach ( [ 'subscriber' => false, 'editor' => true, 'administrator' => true ] as $role => $told ) {
			$this->act_as( $role );
			$data = $this->rest( 'GET', "/wp/v2/docs/$article" )->get_data();

			$this->assertSame( $told, isset( $data['meta']['_is_vendor_doc'] ), $role );
		}

		// Another plugin can put something else in the place of the answer.
		$error = new WP_Error( 'other_plugin' );
		$this->assertSame( $error, $this->service->hide_vendor_flag( $error ) );
	}

	/**
	 * A customer of a shop is no vendor, and each vendor doc is checked for them.
	 */
	public function test_the_number_of_vendor_docs_does_not_change_the_number_of_queries() {
		$this->act_as( 'subscriber' );

		$count = function () {
			wp_cache_flush();
			wp_get_current_user()->has_cap( 'read' );
			$before = get_num_queries();
			$hidden = $this->service->hidden_ids();

			return [ get_num_queries() - $before, count( $hidden ) ];
		};
		$add   = function ( $docs ) {
			for ( $i = 0; $i < $docs; $i++ ) {
				$this->make_doc( 'V_A', 'publish', $this->make_vendor_doc() );
			}
		};

		$add( 2 );
		list( $few, $hidden ) = $count();
		$add( 20 );

		$this->assertSame( [ $few, $hidden + 40 ], $count() );
	}

	/**
	 * The answer is kept for the request, but not past a change of a post.
	 */
	public function test_a_change_in_the_same_request_is_seen() {
		$this->assertFalse( $this->service->is_visible( $this->docs['S_hidden'] ) );

		wp_publish_post( $this->docs['P_priv'] );

		$this->assertTrue( $this->service->is_visible( $this->docs['S_hidden'] ) );
	}
}
