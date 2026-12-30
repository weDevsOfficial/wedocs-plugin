<?php
/**
 * Runtime contract snapshot: what this plugin registers once WordPress is loaded.
 *
 *   wp eval-file tests/contracts/runtime.php snapshot
 *   wp eval-file tests/contracts/runtime.php check
 *
 * REST routes and shortcodes are kept when their callback lives in this plugin.
 * Post types, taxonomies and block types cannot be traced to a plugin, so run
 * this on a site where only weDocs (and weDocs Pro for its own snapshot) is active:
 *   wp --skip-plugins=<every other plugin> eval-file ...
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
    exit( 1 );
}

$root     = str_replace( '\\', '/', dirname( __DIR__, 2 ) ) . '/';
$baseline = __DIR__ . '/baseline';

/**
 * Whether a callback is defined in this plugin.
 */
$is_ours = static function ( $callback ) use ( $root ) {
    try {
        if ( is_array( $callback ) ) {
            $file = ( new ReflectionClass( $callback[0] ) )->getFileName();
        } else {
            $file = ( new ReflectionFunction( $callback ) )->getFileName();
        }
    } catch ( ReflectionException $e ) {
        return false;
    }

    return $file && 0 === strpos( str_replace( '\\', '/', $file ), $root );
};

$lists = [
    'rest-routes' => [],
    'shortcodes'  => [],
    'post-types'  => [],
    'taxonomies'  => [],
];

foreach ( rest_get_server()->get_routes() as $route => $handlers ) {
    foreach ( $handlers as $handler ) {
        if ( empty( $handler['callback'] ) || ! $is_ours( $handler['callback'] ) ) {
            continue;
        }

        $methods = implode( ',', array_keys( array_filter( $handler['methods'] ) ) );
        $open    = isset( $handler['permission_callback'] ) && '__return_true' === $handler['permission_callback'];

        $lists['rest-routes'][] = $methods . ' ' . $route . ( $open ? ' open' : '' );
    }
}

global $shortcode_tags;

foreach ( $shortcode_tags as $tag => $callback ) {
    if ( $is_ours( $callback ) ) {
        $lists['shortcodes'][] = $tag;
    }
}

$lists['post-types'] = array_values( get_post_types( [ '_builtin' => false ] ) );
$lists['taxonomies'] = array_values( get_taxonomies( [ '_builtin' => false ] ) );

$mode   = $args[0] ?? '';
$failed = false;

if ( ! in_array( $mode, [ 'snapshot', 'check' ], true ) ) {
    WP_CLI::error( 'usage: wp eval-file tests/contracts/runtime.php snapshot|check' );
}

foreach ( $lists as $name => $lines ) {
    $lines = array_unique( $lines );
    sort( $lines );
    $file = "$baseline/$name.txt";

    if ( 'snapshot' === $mode ) {
        file_put_contents( $file, $lines ? implode( "\n", $lines ) . "\n" : '' );
        WP_CLI::log( str_pad( $name, 12 ) . count( $lines ) );
        continue;
    }

    $before = is_readable( $file ) ? file( $file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES ) : [];
    $allow  = is_readable( __DIR__ . '/allowed-removals.txt' ) ? file_get_contents( __DIR__ . '/allowed-removals.txt' ) : '';

    foreach ( array_diff( $before, $lines ) as $line ) {
        if ( false !== strpos( $allow, "$name: $line" ) ) {
            continue;
        }

        WP_CLI::log( "REMOVED $name: $line" );
        $failed = true;
    }

    WP_CLI::log( str_pad( $name, 12 ) . count( $before ) . ' in baseline, ' . count( array_diff( $lines, $before ) ) . ' new' );
}

if ( $failed ) {
    WP_CLI::halt( 1 );
}
