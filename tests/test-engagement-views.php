<?php
/**
 * Counting the views of doc pages.
 *
 * @package WeDocs
 */

require_once __DIR__ . '/support/class-wedocs-engagement-testcase.php';
require_once __DIR__ . '/support/trait-wedocs-swap-hooks.php';

use WeDevs\WeDocs\Analytics as OldAnalytics;
use WeDevs\WeDocs\Services\Analytics;

/**
 * Every rule runs twice: on the class that counts today, and with the service
 * on its hook.
 */
class WeDocs_Engagement_Views_Test extends WeDocs_Engagement_TestCase {

	use WeDocs_Swap_Hooks;

	/**
	 * Who counts.
	 *
	 * @return array[]
	 */
	public function data_counters() {
		return [
			'the plugin today' => [ false ],
			'the service'      => [ true ],
		];
	}

	/**
	 * Create a doc and put the service on the hook when it is its turn.
	 *
	 * @param bool $service Whether the service counts.
	 */
	private function start( $service ) {
		$this->make_visibility_tree();

		$_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0';

		if ( $service ) {
			// The old class has a route on rest_api_init as well, which the service has no part in.
			remove_all_actions( 'rest_api_init' );
			$this->assertSame( [ 'template_redirect 10' ], $this->swap_hooks( OldAnalytics::class, wedocs_get_container()->get( Analytics::class ) ) );
		}
	}

	/**
	 * Views stored for a doc after a page view.
	 *
	 * @param string $name  Fixture name.
	 * @param string $query Added to the URL.
	 *
	 * @return string
	 */
	private function views_after_visit( $name, $query = '' ) {
		$this->go_to( add_query_arg( wp_parse_args( $query ), get_permalink( $this->docs[ $name ] ) ) );
		ob_start();
		do_action( 'template_redirect' );
		ob_end_clean();

		return get_post_meta( $this->docs[ $name ], 'wedocs_views', true );
	}

	/**
	 * Once in six hours for the same address and browser.
	 *
	 * @dataProvider data_counters
	 *
	 * @param bool $service Whether the service counts.
	 */
	public function test_a_visitor_is_counted_once( $service ) {
		$this->start( $service );

		$this->assertSame( '1', $this->views_after_visit( 'PUB' ) );
		$this->assertSame( '1', $this->views_after_visit( 'PUB' ) );

		$_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.9';
		$this->assertSame( '1', $this->views_after_visit( 'PUB' ) );

		$key = 'wedocs_view_' . $this->docs['PUB'] . '_' . md5( '203.0.113.7Mozilla/5.0' );
		$this->assertSame( 1, (int) get_transient( $key ) );
		$this->assertEqualsWithDelta( 6 * HOUR_IN_SECONDS, get_option( '_transient_timeout_' . $key ) - time(), 5 );

		$_SERVER['REMOTE_ADDR'] = '203.0.113.99';
		$this->views_after_visit( 'PUB' );
		$_SERVER['HTTP_USER_AGENT'] = 'Another/1.0';
		$this->views_after_visit( 'PUB' );
		wp_cache_flush();

		$this->assertSame( '3', get_post_meta( $this->docs['PUB'], 'wedocs_views', true ) );
	}

	/**
	 * Crawlers, previews, feeds, and whoever can edit the doc.
	 *
	 * @dataProvider data_counters
	 *
	 * @param bool $service Whether the service counts.
	 */
	public function test_who_is_not_counted( $service ) {
		$this->start( $service );

		$_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (compatible; Googlebot/2.1)';
		$this->assertSame( '', $this->views_after_visit( 'PUB' ) );

		$_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0';
		$this->assertSame( '', $this->views_after_visit( 'PUB', 'preview=true' ) );
		$this->assertSame( '', $this->views_after_visit( 'PUB', 'feed=rss2' ) );

		foreach ( [ 'editor', 'administrator' ] as $role ) {
			$this->act_as( $role );
			$this->assertSame( '', $this->views_after_visit( 'PUB' ), $role );
		}

		foreach ( [ 'subscriber', 'author' ] as $count => $role ) {
			$this->act_as( $role );
			$_SERVER['REMOTE_ADDR'] = "203.0.113.2$count";
			$this->views_after_visit( 'PUB' );
			wp_cache_flush();
			$this->assertSame( (string) ( $count + 1 ), get_post_meta( $this->docs['PUB'], 'wedocs_views', true ), $role );
		}
	}

	/**
	 * A page that is no doc, and a doc the visitor cannot read.
	 *
	 * @dataProvider data_counters
	 *
	 * @param bool $service Whether the service counts.
	 */
	public function test_only_a_doc_that_was_shown_is_counted( $service ) {
		$this->start( $service );
		$this->make_doc( 'PAGE', 'publish', 0, [ 'post_type' => 'page' ] );

		$this->assertSame( '', $this->views_after_visit( 'PAGE' ) );
		$this->assertSame( '', $this->views_after_visit( 'P_priv' ) );
		$this->assertSame( '', $this->views_after_visit( 'A_hidden' ) );
		$this->assertSame( '1', $this->views_after_visit( 'PUB_S' ) );
	}

	/**
	 * A site with an object cache reads the new number at once. The old class
	 * leaves the old number in the cache.
	 */
	public function test_the_service_shows_a_new_view_at_once() {
		$this->start( true );

		$this->assertSame( '1', $this->views_after_visit( 'PUB' ) );
		$_SERVER['REMOTE_ADDR'] = '203.0.113.99';
		$this->assertSame( '2', $this->views_after_visit( 'PUB' ) );
	}

	/**
	 * Until the old class goes, a view must not be counted twice.
	 */
	public function test_the_plugin_does_not_hook_the_service() {
		$this->assertNotInstanceOf( 'WeDevs\WeDocs\Framework\Contracts\Hookable', wedocs_get_container()->get( Analytics::class ) );
	}
}
