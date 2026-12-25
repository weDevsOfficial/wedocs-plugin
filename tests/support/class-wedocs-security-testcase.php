<?php
/**
 * Base test case for REST and front-end security tests.
 *
 * @package WeDocs
 */

/**
 * Runs as a front-end request: the context of a page view and of a REST call.
 */
abstract class WeDocs_Security_TestCase extends WP_UnitTestCase {

	use WeDocs_Security_Fixtures;

	/**
	 * Start every test as a logged-out visitor with a fresh REST server.
	 */
	public function set_up() {
		parent::set_up();

		$GLOBALS['wp_rest_server'] = null;
		$_SERVER['REMOTE_ADDR']    = '203.0.113.7';
		unset( $_COOKIE['wedocs_response'] );

		wp_set_current_user( 0 );
		$this->start_new_request();
	}

	/**
	 * Drop the REST server and whatever the last request left behind.
	 */
	public function tear_down() {
		$GLOBALS['wp_rest_server'] = null;
		$_SERVER['REMOTE_ADDR']    = '127.0.0.1';
		unset( $_COOKIE['wedocs_response'] );

		foreach ( array_keys( $_COOKIE ) as $name ) {
			if ( 0 === strpos( $name, 'wp-postpass_' ) ) {
				unset( $_COOKIE[ $name ] );
			}
		}

		$this->start_new_request();

		parent::tear_down();
	}

	/**
	 * Ids found by the front-end main query for a URL.
	 *
	 * @param string $url URL.
	 *
	 * @return int[]
	 */
	protected function main_query_ids( $url ) {
		$this->start_new_request();
		$this->go_to( $url );

		$ids = array_map( 'intval', wp_list_pluck( $GLOBALS['wp_query']->posts, 'ID' ) );
		sort( $ids );

		return $ids;
	}

	/**
	 * Load a front-end URL the way index.php does and return what was sent.
	 *
	 * Runs the main query, then WordPress' template loader: template_redirect,
	 * the chosen template, wp_head and wp_footer, or the feed.
	 *
	 * @param string $url URL.
	 *
	 * @return array{status:int, html:string}
	 */
	protected function visit( $url ) {
		$this->start_new_request();

		$status = 200;
		$record = static function ( $header, $code ) use ( &$status ) {
			$status = (int) $code;

			return $header;
		};

		add_filter( 'status_header', $record, 10, 2 );
		add_filter( 'wp_using_themes', '__return_true' );
		// A canonical redirect ends the PHP process, so the URL is served as asked.
		add_filter( 'redirect_canonical', '__return_false' );

		$this->go_to( $url );

		// Templates run in the global scope on a site.
		global $post;

		ob_start();

		try {
			require ABSPATH . WPINC . '/template-loader.php';
		} finally {
			$html = ob_get_clean();
		}

		remove_filter( 'status_header', $record, 10 );

		return [
			'status' => $status,
			'html'   => $html,
		];
	}

	/**
	 * Give the visitor the cookie WordPress sets after the right post password.
	 *
	 * @param string $password Post password.
	 *
	 * @return void
	 */
	protected function enter_post_password( $password ) {
		require_once ABSPATH . WPINC . '/class-phpass.php';

		$hasher = new PasswordHash( 8, true );

		$_COOKIE[ 'wp-postpass_' . COOKIEHASH ] = $hasher->HashPassword( $password );
	}
}
