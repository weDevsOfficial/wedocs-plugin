<?php
/**
 * The visibility service, on the hooks of the class it takes over from.
 *
 * @package WeDocs
 */

require_once __DIR__ . '/support/class-wedocs-visibility-testcase.php';
require_once __DIR__ . '/support/trait-wedocs-swap-hooks.php';

use WeDevs\WeDocs\DocVisibility as OldDocVisibility;
use WeDevs\WeDocs\Services\DocVisibility;

/**
 * Every rule of the old class holds when only the service is hooked.
 */
class WeDocs_Service_Doc_Visibility_Test extends WeDocs_Visibility_TestCase {

	use WeDocs_Swap_Hooks;

	/**
	 * The service.
	 *
	 * @var DocVisibility
	 */
	private $service;

	/**
	 * Take the old class off its hooks and put the service on them.
	 */
	public function set_up() {
		parent::set_up();

		$this->service = wedocs_get_container()->get( DocVisibility::class );

		$this->assertSame(
			[
				'pre_get_posts 20',
				'rest_docs_query 10',
				'rest_post_search_query 10',
				'rest_request_before_callbacks 10',
				'template_redirect 1',
				'wp_sitemaps_posts_query_args 10',
			],
			$this->swap_hooks( OldDocVisibility::class, $this->service )
		);
	}

	/**
	 * Until the old class goes, the service must not run a second time next to it.
	 */
	public function test_the_plugin_does_not_hook_the_service() {
		$this->assertNotInstanceOf( 'WeDevs\WeDocs\Framework\Contracts\Hookable', $this->service );
	}

	/**
	 * The ids and the query args, against the old class.
	 */
	public function test_it_answers_what_the_old_class_answers() {
		$this->make_doc( 'MIXED', 'publish', $this->docs['PUB'] );
		$this->make_doc( 'NESTED_DRAFT', 'draft', $this->docs['S_hidden'] );
		$this->make_doc( 'NESTED', 'publish', $this->docs['NESTED_DRAFT'] );

		$queries = [
			[ 's' => 'word' ],
			[ 'post__in' => array_values( $this->docs ) ],
			[ 'post__in' => [ $this->docs['S_hidden'] ], 'post__not_in' => [ 999999 ] ],
			[ 'post__in' => [] ],
		];

		foreach ( [ 'guest', 'subscriber', 'author', 'editor', 'administrator' ] as $role ) {
			$this->act_as( $role );
			$this->start_new_request();

			$this->assertEqualsCanonicalizing( OldDocVisibility::hidden_ids(), $this->service->hidden_ids(), $role );
			$this->assertEqualsCanonicalizing( OldDocVisibility::hidden_ids( 0 ), $this->service->hidden_ids( 0 ), $role );

			foreach ( $this->docs as $name => $id ) {
				$this->assertSame( OldDocVisibility::is_visible( $id ), $this->service->is_visible( $id ), "$role $name" );
			}

			foreach ( $queries as $args ) {
				$old = OldDocVisibility::restrict_query_args( $args );
				$new = $this->service->restrict_query_args( $args );

				$this->assertEqualsCanonicalizing( $old['post__not_in'] ?? [], $new['post__not_in'] ?? [], $role );
				unset( $old['post__not_in'], $new['post__not_in'] );
				$this->assertSame( $old, $new, $role );
			}
		}
	}

	/**
	 * The old class keeps its answer for the whole request, also after the
	 * request itself published the doc. The service notices.
	 */
	public function test_a_change_in_the_same_request_is_seen() {
		$this->assertFalse( $this->service->is_visible( $this->docs['S_hidden'] ) );

		wp_publish_post( $this->docs['P_priv'] );

		$this->assertTrue( $this->service->is_visible( $this->docs['S_hidden'] ) );
	}
}
