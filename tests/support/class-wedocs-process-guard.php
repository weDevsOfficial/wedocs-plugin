<?php
/**
 * Keeps the PHP process of a test run alive, and fails the run when it ends early.
 *
 * @package WeDocs
 */

use PHPUnit\Runner\AfterLastTestHook;
use PHPUnit\Runner\AfterTestHook;
use PHPUnit\Runner\BeforeFirstTestHook;
use PHPUnit\Runner\BeforeTestHook;

/**
 * Code under test that ends PHP (wp_send_json_*(), wp_die(), a redirect
 * followed by exit) ends PHPUnit with it: the tests after it never run, no
 * result is printed and the exit code is 0, which a script or a CI job reads
 * as a pass.
 *
 * Two layers. The WordPress filters turn the endings WordPress lets a test
 * intercept into exceptions, so the test goes on and can assert on what was
 * sent. The PHPUnit hooks catch every other ending (a bare exit or die): the
 * run then exits 1 and names the test that was running.
 *
 * The hooks are registered in phpunit.xml.dist, the filters in tests/bootstrap.php.
 */
class WeDocs_Process_Guard implements BeforeFirstTestHook, BeforeTestHook, AfterTestHook, AfterLastTestHook {

	/**
	 * Whether tests are running and PHPUnit has not reported yet.
	 *
	 * @var bool
	 */
	private static $armed = false;

	/**
	 * The test that is running, empty between two tests.
	 *
	 * @var string
	 */
	private static $running = '';

	/**
	 * The last test that ended.
	 *
	 * @var string
	 */
	private static $last = '';

	/**
	 * Whether the run is watched. False when PHPUnit runs without the hooks.
	 *
	 * @return bool
	 */
	public static function is_armed() {
		return self::$armed;
	}

	/**
	 * Start watching.
	 */
	public function executeBeforeFirstTest(): void {
		self::$armed = true;

		register_shutdown_function( [ __CLASS__, 'fail_on_early_exit' ] );
	}

	/**
	 * Remember the test that starts.
	 *
	 * @param string $test Class and method.
	 */
	public function executeBeforeTest( string $test ): void {
		self::$running = $test;
	}

	/**
	 * Remember the test that ended.
	 *
	 * @param string $test Class and method.
	 * @param float  $time Seconds it took.
	 */
	public function executeAfterTest( string $test, float $time ): void {
		self::$last    = $test;
		self::$running = '';
	}

	/**
	 * Every test ran: PHPUnit prints its result next and sets the exit code.
	 */
	public function executeAfterLastTest(): void {
		self::$armed = false;
	}

	/**
	 * Fail the run when PHP ends while tests are still running.
	 *
	 * @return void
	 */
	public static function fail_on_early_exit() {
		if ( ! self::$armed ) {
			return;
		}

		if ( '' !== self::$running ) {
			$where = 'while this test was running: ' . self::$running;
		} elseif ( '' !== self::$last ) {
			$where = 'after this test: ' . self::$last;
		} else {
			$where = 'before the first test';
		}

		fwrite(
			STDERR,
			PHP_EOL . PHP_EOL
			. 'FAILED: PHP ended before PHPUnit printed its result, ' . $where . '.' . PHP_EOL
			. 'The code under test called exit() or die(), or PHP hit a fatal error. The tests after it did not run.' . PHP_EOL
			. 'This run does not count as passed, whatever is printed above. Exit code 1.' . PHP_EOL
		);

		exit( 1 );
	}

	/**
	 * Turn the endings WordPress lets a test intercept into exceptions.
	 *
	 * Called once from the bootstrap, so the filters hold for every test of
	 * every class: the test library keeps the hooks that exist before the
	 * first test.
	 *
	 * @return void
	 */
	public static function add_filters() {
		add_filter( 'wp_doing_ajax', [ __CLASS__, 'send_json_through_wp_die' ], PHP_INT_MAX );
		add_filter( 'wp_redirect', [ __CLASS__, 'refuse_redirect' ], PHP_INT_MAX );

		// The test library replaces the default and the Ajax handler; these are the others.
		foreach ( [ 'wp_die_json_handler', 'wp_die_jsonp_handler', 'wp_die_xml_handler', 'wp_die_xmlrpc_handler' ] as $hook ) {
			add_filter( $hook, [ __CLASS__, 'get_die_handler' ], PHP_INT_MAX );
		}
	}

	/**
	 * Answer "this is admin-ajax" to wp_send_json(), and to nobody else.
	 *
	 * Outside admin-ajax wp_send_json() ends PHP with a bare die. Told that it
	 * runs in an Ajax request it calls wp_die() instead, which the test library
	 * turns into an exception. Every other caller keeps the real answer, so the
	 * code under test still sees a REST or a page request.
	 *
	 * @param bool $doing_ajax Whether this is an admin-ajax request.
	 *
	 * @return bool
	 */
	public static function send_json_through_wp_die( $doing_ajax ) {
		if ( $doing_ajax ) {
			return true;
		}

		// 0: this method, 1 and 2: the filter, 3: wp_doing_ajax(), 4: its caller.
		$trace = debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 5 ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace

		return isset( $trace[4]['function'] ) && 'wp_send_json' === $trace[4]['function'];
	}

	/**
	 * Stop a redirect before the exit that follows it.
	 *
	 * @param string $location Where the code under test redirects to.
	 *
	 * @throws RuntimeException Always.
	 */
	public static function refuse_redirect( $location ) {
		throw new RuntimeException( 'The code under test redirected to ' . $location . ', which ends the request. Stop the redirect in the test, or assert on this exception.' );
	}

	/**
	 * The wp_die() handler for JSON, JSONP, XML and XML-RPC requests.
	 *
	 * @return callable
	 */
	public static function get_die_handler() {
		return [ __CLASS__, 'die_handler' ];
	}

	/**
	 * Throw where WordPress would print the message and end PHP, as the test
	 * library does for its own two handlers.
	 *
	 * @param string|WP_Error $message The wp_die() message.
	 * @param string          $title   The wp_die() title.
	 * @param string|array    $args    The wp_die() arguments.
	 *
	 * @throws WPDieException Always.
	 */
	public static function die_handler( $message, $title = '', $args = [] ) {
		if ( is_wp_error( $message ) ) {
			$message = $message->get_error_message();
		}

		throw new WPDieException( is_scalar( $message ) ? (string) $message : '0', is_array( $args ) && isset( $args['response'] ) ? (int) $args['response'] : 0 );
	}
}
