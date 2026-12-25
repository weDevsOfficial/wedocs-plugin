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
 */
ob_start(
    static function ( $buffer ) {
        fwrite( STDOUT, $buffer );

        return '';
    },
    1
);

$_tests_dir = getenv( 'WP_TESTS_DIR' );

if ( !$_tests_dir ) {
    $_tests_dir = rtrim( sys_get_temp_dir(), '/\\' ) . '/wordpress-tests-Appsero';
}

if ( !file_exists( $_tests_dir . '/includes/functions.php' ) ) {
    echo "Could not find $_tests_dir/includes/functions.php, have you run bin/install-wp-tests.sh ?" . PHP_EOL; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    exit( 1 );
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

require_once __DIR__ . '/support/trait-wedocs-security-fixtures.php';
require_once __DIR__ . '/support/class-wedocs-security-testcase.php';
require_once __DIR__ . '/support/class-wedocs-ajax-testcase.php';
