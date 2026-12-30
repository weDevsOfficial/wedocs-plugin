<?php
/**
 * Base test case for admin-ajax security tests.
 *
 * @package WeDocs
 */

/**
 * Runs each action the way wp-admin/admin-ajax.php does.
 */
abstract class WeDocs_Ajax_TestCase extends WP_Ajax_UnitTestCase {

	use WeDocs_Security_Fixtures;

	/**
	 * HTTP status of the last admin-ajax response.
	 *
	 * @var int
	 */
	private $ajax_status = 200;

	/**
	 * Load what admin-ajax.php loads before it runs an action.
	 */
	public static function set_up_before_class() {
		parent::set_up_before_class();

		require_once ABSPATH . 'wp-admin/includes/admin.php';
	}

	/**
	 * Start every test as a logged-out visitor inside an admin-ajax request.
	 */
	public function set_up() {
		parent::set_up();

		$_SERVER['REMOTE_ADDR'] = '203.0.113.7';
		unset( $_COOKIE['wedocs_response'] );

		wp_set_current_user( 0 );
		reset_phpmailer_instance();

		add_filter( 'status_header', [ $this, 'record_status_header' ], 10, 2 );

		$this->boot_plugin_as_admin_ajax();
		$this->start_new_request();
	}

	/**
	 * Drop whatever the last request left behind.
	 */
	public function tear_down() {
		$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
		$_REQUEST               = [];
		unset( $_COOKIE['wedocs_response'] );

		$this->start_new_request();

		parent::tear_down();
	}

	/**
	 * Register the plugin's hooks the way an admin-ajax request does.
	 *
	 * Harness: the test process boots the plugin once, as a front-end request.
	 * admin-ajax.php is an admin request (is_admin() is true), so the plugin
	 * loads a different set of classes there: the front-end ones are absent and
	 * the Ajax handlers are present. A test that kept the front-end hooks would
	 * pass on protections a real admin-ajax request never has. So the hooks of
	 * the first boot are dropped and the plugin boots again in this context.
	 * WP_UnitTestCase puts the original hooks back after the test.
	 *
	 * @return void
	 */
	private function boot_plugin_as_admin_ajax() {
		global $wp_filter;

		$plugin_classes = dirname( __DIR__, 2 ) . '/includes/';

		foreach ( $wp_filter as $hook_name => $hook ) {
			foreach ( $hook->callbacks as $priority => $callbacks ) {
				foreach ( $callbacks as $callback ) {
					$function = $callback['function'];

					if ( $function instanceof Closure ) {
						$source = new ReflectionFunction( $function );
					} elseif ( is_array( $function ) && ( is_object( $function[0] ) || class_exists( $function[0] ) ) ) {
						$source = new ReflectionClass( $function[0] );
					} else {
						continue;
					}

					if ( 0 === strpos( (string) $source->getFileName(), $plugin_classes ) ) {
						remove_filter( $hook_name, $function, $priority );
					}
				}
			}
		}

		$this->assertTrue( is_admin() && wp_doing_ajax(), 'The test must run as an admin-ajax request.' );

		wedocs()->init_classes();
	}

	/**
	 * Remember the status code a handler sends with wp_send_json_*().
	 *
	 * @param string $header Status header.
	 * @param int    $code   Status code.
	 *
	 * @return string
	 */
	public function record_status_header( $header, $code ) {
		$this->ajax_status = (int) $code;

		return $header;
	}

	/**
	 * Remember the status code wp_die() was called with, then stop the action.
	 *
	 * @param string       $message Message.
	 * @param string       $title   Title.
	 * @param string|array $args    Arguments.
	 *
	 * @throws WPAjaxDieStopException     When nothing was printed.
	 * @throws WPAjaxDieContinueException When the handler printed a response.
	 */
	public function dieHandler( $message, $title = '', $args = [] ) {
		// wp_send_json() dies with a null response: the status was sent before.
		if ( is_array( $args ) && isset( $args['response'] ) ) {
			$this->ajax_status = (int) $args['response'];
		}

		parent::dieHandler( $message );
	}

	/**
	 * Run an admin-ajax action as the current user, as a fresh request.
	 *
	 * Mirrors the end of wp-admin/admin-ajax.php: a logged-in user gets
	 * wp_ajax_{action}, a visitor wp_ajax_nopriv_{action}, and an action
	 * without a handler answers 400 with the body 0.
	 *
	 * @param string $action  Action name.
	 * @param array  $post    POST fields.
	 * @param array  $cookies Cookies sent with the request.
	 *
	 * @return array{status:int, body:string, json:mixed}
	 */
	protected function ajax( $action, $post = [], $cookies = [] ) {
		$this->start_new_request();

		$this->_last_response = '';
		$this->ajax_status    = 200;

		$_POST    = array_merge( $post, [ 'action' => $action ] );
		$_GET     = [];
		$_REQUEST = $_POST;

		unset( $_COOKIE['wedocs_response'] );
		foreach ( $cookies as $name => $value ) {
			$_COOKIE[ $name ] = $value;
		}

		$hook = ( is_user_logged_in() ? 'wp_ajax_' : 'wp_ajax_nopriv_' ) . $action;

		try {
			ob_start();

			do_action( 'admin_init' );

			if ( ! has_action( $hook ) ) {
				wp_die( '0', 400 );
			}

			do_action( $hook );

			wp_die( '0' );
		} catch ( WPAjaxDieContinueException $e ) {
			unset( $e );
		} catch ( WPAjaxDieStopException $e ) {
			// Nothing was printed: the body is the wp_die() message itself.
			$this->_last_response = $e->getMessage();
		} catch ( Throwable $e ) {
			ob_end_clean();

			throw $e;
		}

		foreach ( array_keys( $cookies ) as $name ) {
			unset( $_COOKIE[ $name ] );
		}

		return [
			'status' => $this->ajax_status,
			'body'   => $this->_last_response,
			'json'   => json_decode( $this->_last_response, true ),
		];
	}

	/**
	 * Mails sent since the test started.
	 *
	 * @return array[] Each with to (address and name pairs), subject, body and header.
	 */
	protected function sent_mails() {
		return tests_retrieve_phpmailer_instance()->mock_sent;
	}

	/**
	 * A nonce for the current user, as the page would print it.
	 *
	 * @param string $action Nonce action.
	 *
	 * @return string
	 */
	protected function nonce( $action = 'wedocs-ajax' ) {
		return wp_create_nonce( $action );
	}
}
