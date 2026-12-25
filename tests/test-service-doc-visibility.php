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
	 * The answer is kept for the request, but not past a change of a post.
	 */
	public function test_a_change_in_the_same_request_is_seen() {
		$this->assertFalse( $this->service->is_visible( $this->docs['S_hidden'] ) );

		wp_publish_post( $this->docs['P_priv'] );

		$this->assertTrue( $this->service->is_visible( $this->docs['S_hidden'] ) );
	}
}
