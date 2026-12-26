<?php
/**
 * Counting the views of doc pages.
 *
 * @package WeDocs
 */

require_once __DIR__ . '/support/class-wedocs-engagement-testcase.php';

/**
 * Who is counted, and when.
 */
class WeDocs_Engagement_Views_Test extends WeDocs_Engagement_TestCase {

	/**
	 * Create docs and be a visitor.
	 */
	private function start() {
		$this->make_visibility_tree();

		$_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0';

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
	 */
	public function test_a_visitor_is_counted_once() {
		$this->start();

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
	 */
	public function test_who_is_not_counted() {
		$this->start();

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
	 */
	public function test_only_a_doc_that_was_shown_is_counted() {
		$this->start();
		$this->make_doc( 'PAGE', 'publish', 0, [ 'post_type' => 'page' ] );

		$this->assertSame( '', $this->views_after_visit( 'PAGE' ) );
		$this->assertSame( '', $this->views_after_visit( 'P_priv' ) );
		$this->assertSame( '', $this->views_after_visit( 'A_hidden' ) );
		$this->assertSame( '1', $this->views_after_visit( 'PUB_S' ) );
	}

	/**
	 * A browser that loads a page before its link is clicked says so. The page then has the view counted once it is shown.
	 */
	public function test_a_page_that_was_loaded_early_is_counted_when_it_is_opened() {
		$this->start();
		$analytics = wedocs_get_container()->get( \WeDevs\WeDocs\Services\Analytics::class );
		$prerender = wedocs_get_container()->get( \WeDevs\WeDocs\Frontend\Prerender::class );
		$script    = static function () use ( $prerender ) {
			ob_start();
			$prerender->print_count();
			return ob_get_clean();
		};

		$this->assertSame( '1', $this->views_after_visit( 'PUB_S' ) );
		$this->assertSame( '', $script(), 'It is counted already.' );

		$_SERVER['HTTP_SEC_PURPOSE'] = 'prefetch;prerender';
		$this->assertSame( '', $this->views_after_visit( 'PUB' ) );
		$this->assertSame( $this->docs['PUB'], $analytics->uncounted() );
		$this->assertStringContainsString( 'analytics\/view', $script() );
		$this->assertStringNotContainsString( 'X-WP-Nonce', $script(), 'A page for everybody can be cached.' );

		$this->act_as( 'editor' );
		$this->views_after_visit( 'PUB' );
		$this->assertSame( 0, $analytics->uncounted(), 'Who can edit the doc is never counted.' );
		unset( $_SERVER['HTTP_SEC_PURPOSE'] );
		$this->act_as( '' );

		$report = function ( $doc ) {
			$request = new WP_REST_Request( 'POST', '/wedocs/v1/analytics/view' );
			$request->set_body_params( [ 'doc' => $doc ] );
			$status = rest_do_request( $request )->get_status();
			wp_cache_flush();

			return [ $status, get_post_meta( (int) $doc, 'wedocs_views', true ) ];
		};

		$this->assertSame( [ 204, '1' ], $report( $this->docs['PUB'] ) );
		$this->assertSame( [ 204, '1' ], $report( $this->docs['PUB'] ), 'Once for each visitor.' );
		$this->assertSame( [ 404, '' ], $report( $this->docs['P_priv'] ) );
		$this->assertSame( [ 404, '' ], $report( $this->docs['A_hidden'] ), 'Below a doc that is closed.' );
		$this->assertSame( [ 404, '' ], $report( $this->make_doc( 'PAGE', 'publish', 0, [ 'post_type' => 'page' ] ) ) );
		$this->assertSame( [ 404, '' ], $report( 99999999 ) );
		$this->assertSame( 400, $report( 'x' )[0] );

		$_SERVER['HTTP_USER_AGENT'] = 'Googlebot/2.1';
		$this->assertSame( [ 204, '1' ], $report( $this->docs['PUB'] ) );
	}

	/**
	 * Only the page weDocs draws itself names links to load early, and a site can say no.
	 */
	public function test_which_pages_load_the_next_doc_early() {
		$rules = static function () {
			ob_start();
			wedocs_get_container()->get( \WeDevs\WeDocs\Frontend\Prerender::class )->print_rules();
			return ob_get_clean();
		};

		$read  = static function () use ( $rules ) {
			preg_match( '#<script type="speculationrules">\s*(.+?)\s*</script>#s', $rules(), $found );

			return json_decode( $found[1], true )['prerender'][0];
		};
		$home = self::factory()->post->create( [ 'post_type' => 'page', 'post_name' => 'handbook' ] );
		update_option( 'wedocs_settings', [ 'general' => [ 'docs_home' => $home ] ] );
		$this->set_permalink_structure( '/%postname%/' );
		// A test before this one may have drawn a doc page.
		wp_dequeue_style( 'wedocs-single-doc' );

		// Any page can have a menu that leads to the docs.
		$rule = $read();
		$this->assertSame( 'moderate', $rule['eagerness'], 'Not every link of the page at once.' );
		$this->assertCount( 1, $rule['where']['or'] );
		[ $to, $not_address, $not_link ] = $rule['where']['or'][0]['and'];
		$this->assertContains( '/handbook/', $to['or'][0]['href_matches'] );
		$this->assertContains( '/docs/*', $to['or'][0]['href_matches'] );
		$this->assertContains( '/*\\?(.+)', $not_address['not']['href_matches'], 'A link that does something.' );
		$this->assertStringContainsString( '.no-prerender', $not_link['not']['selector_matches'] );

		wp_enqueue_style( 'wedocs-single-doc', 'x.css', [], '1' );
		$this->assertCount( 2, $read()['where']['or'] );

		add_filter( 'wedocs_prerender_docs', '__return_false' );
		$this->assertSame( '', $rules() );
		wp_dequeue_style( 'wedocs-single-doc' );
	}

	/**
	 * A site with an object cache reads the new number at once.
	 */
	public function test_the_service_shows_a_new_view_at_once() {
		$this->start();

		$this->assertSame( '1', $this->views_after_visit( 'PUB' ) );
		$_SERVER['REMOTE_ADDR'] = '203.0.113.99';
		$this->assertSame( '2', $this->views_after_visit( 'PUB' ) );
	}
}
