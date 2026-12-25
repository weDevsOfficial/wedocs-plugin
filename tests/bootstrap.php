<?php

/*
 * This file is part of weDocs.
 *
 * (c) Tareq Hasan <tareq@wedevs.com>
 *
 * This source file is subject to the GNU GPL v2 or later
 * that is bundled with this source code in the file LICENSE.
 */

/*
 * PHPUnit and the WordPress test bootstrap print through PHP's output layer,
 * which marks the HTTP headers as sent. Code under test would then skip its
 * status codes (wp_send_json() checks headers_sent()) and setcookie() would
 * warn, neither of which happens in a real request. Passing the output
 * straight to STDOUT keeps the headers unsent.
 *
 * A test in a process of its own (@runInSeparateProcess) is the exception:
 * PHPUnit loads this file there with $GLOBALS['__PHPUNIT_BOOTSTRAP'] set,
 * prints nothing while the test runs and reads the result from the output. It
 * sends a failure as a serialized exception; the arguments in its stack trace
 * hold the test case and, through it, closures of the plugin, which cannot be
 * serialized. With them the failure would arrive as "ended unexpectedly" in
 * place of its own message, so the trace is kept without arguments.
 */
if ( isset( $GLOBALS['__PHPUNIT_BOOTSTRAP'] ) ) {
    ini_set( 'zend.exception_ignore_args', '1' ); // phpcs:ignore WordPress.PHP.IniSet.Risky
} else {
    ob_start(
        static function ( $buffer ) {
            fwrite( STDOUT, $buffer );

            return '';
        },
        1
    );
}

$_tests_dir = getenv( 'WP_TESTS_DIR' );

if ( !$_tests_dir ) {
    $_tests_dir = rtrim( sys_get_temp_dir(), '/\\' ) . '/wordpress-tests-Appsero';
}

if ( !file_exists( $_tests_dir . '/includes/functions.php' ) ) {
    echo "Could not find $_tests_dir/includes/functions.php, have you run bin/install-wp-tests.sh ?" . PHP_EOL; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    exit( 1 );
}

// wedocs.php loads this file whatever the test, and would stop with a bare PHP error.
if ( ! file_exists( dirname( __DIR__ ) . '/assets/build/blocks/helpers/block-styles.php' ) ) {
    echo 'The built assets are missing. Build the plugin first: pnpm install && pnpm run build' . PHP_EOL;
    exit( 1 );
}

require_once __DIR__ . '/support/class-wedocs-process-guard.php';

// Not in the process of a single isolated test, where PHPUnit watches the exit
// itself, nor when PHPUnit only lists the tests.
if ( ! isset( $GLOBALS['__PHPUNIT_BOOTSTRAP'] ) && ! preg_grep( '/^--list-/', $_SERVER['argv'] ) ) {
    WeDocs_Process_Guard::arm();
}

// Give access to tests_add_filter() function.
require_once $_tests_dir . '/includes/functions.php';

/**
 * Manually load the plugin being tested.
 */
function _manually_load_plugin() {
    require dirname( __DIR__ ) . '/wedocs.php';
}
tests_add_filter( 'muplugins_loaded', '_manually_load_plugin' );

/**
 * Run the suite on a theme that exists, so that pages can be rendered.
 *
 * The test library's default theme is a name without files.
 */
function _wedocs_tests_theme() {
    return 'twentytwentyfive';
}
tests_add_filter( 'pre_option_template', '_wedocs_tests_theme' );
tests_add_filter( 'pre_option_stylesheet', '_wedocs_tests_theme' );

// Start up the WP testing environment.
require $_tests_dir . '/includes/bootstrap.php';

/*
 * A site gets weDocs through activation, which gives the docs capabilities to
 * the administrator and editor roles. Loading the file alone skips that.
 */
do_action( 'activate_' . plugin_basename( dirname( __DIR__ ) . '/wedocs.php' ) );

// Activation leaves a one-time flag that sends the next admin request to the
// weDocs screen and ends it. The site under test is past that first visit.
delete_option( 'wedocs_activation_redirect' );

// The roles in memory predate activation; a later request reads them again.
wp_roles()->for_site();

// Code under test that ends the request must not end the run with it.
WeDocs_Process_Guard::add_filters();

require_once __DIR__ . '/support/trait-wedocs-security-fixtures.php';
require_once __DIR__ . '/support/class-wedocs-security-testcase.php';
require_once __DIR__ . '/support/class-wedocs-ajax-testcase.php';
