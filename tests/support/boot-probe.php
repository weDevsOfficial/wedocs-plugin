<?php
/**
 * Boot WordPress with one copy of weDocs and print what the plugin attached.
 *
 *   php tests/support/boot-probe.php <plugin-dir> <front|admin|rest|ajax> [--before=<file>] [--with=<pro-dir>]
 *
 * Prints every callback the plugin's own code added to any hook (hook,
 * priority, callback, in the order WordPress calls them) and what the wedocs()
 * facade answers. The output is made to be compared with diff: run it on two
 * copies of the plugin to see what differs in how they start.
 *
 * --before is a PHP file loaded before WordPress, to put an unprefixed
 * League\Container in memory first: fake-unprefixed-container.php, or the
 * vendor/autoload.php of a plugin that ships the real library.
 *
 * --with is the folder of weDocs Pro: it is loaded after weDocs, as WordPress
 * loads it, and its callbacks are listed too.
 *
 * Needs WP_TESTS_DIR and WP_TESTS_DB as the test suite does, and a database the
 * suite has already installed: run PHPUnit once first. The probe installs and
 * deletes nothing there.
 *
 * @package WeDocs
 */

if ( 'cli' !== PHP_SAPI ) {
	exit( 1 );
}

$probe_plugin  = isset( $argv[1] ) ? realpath( $argv[1] ) : false;
$probe_context = isset( $argv[2] ) ? $argv[2] : '';
$probe_first   = '';
$probe_pro     = '';
$probe_tests   = getenv( 'WP_TESTS_DIR' );

foreach ( array_slice( $argv, 3 ) as $probe_option ) {
	if ( 0 === strpos( $probe_option, '--before=' ) ) {
		$probe_first = substr( $probe_option, 9 );
	} elseif ( 0 === strpos( $probe_option, '--with=' ) ) {
		$probe_pro = realpath( substr( $probe_option, 7 ) );
	}
}

if ( ! $probe_plugin || ! in_array( $probe_context, [ 'front', 'admin', 'rest', 'ajax' ], true ) || ! $probe_tests || false === $probe_pro ) {
	fwrite( STDERR, "usage: WP_TESTS_DIR=... WP_TESTS_DB=... php boot-probe.php <plugin-dir> <front|admin|rest|ajax> [--before=<file>] [--with=<pro-dir>]\n" );
	exit( 2 );
}

if ( '' !== $probe_first ) {
	require $probe_first;

	// An autoloader only knows the class; make it the one in memory.
	class_exists( 'League\Container\Container' );
	interface_exists( 'Psr\Container\ContainerInterface' );
}

// An admin-ajax request is an admin request that also sets DOING_AJAX.
if ( in_array( $probe_context, [ 'admin', 'ajax' ], true ) ) {
	define( 'WP_ADMIN', true );
}

if ( 'ajax' === $probe_context ) {
	define( 'DOING_AJAX', true );
}

require $probe_tests . '/wp-tests-config.php';
require_once $probe_tests . '/includes/functions.php';

$_SERVER['HTTP_HOST']       = WP_TESTS_DOMAIN;
$_SERVER['SERVER_NAME']     = WP_TESTS_DOMAIN;
$_SERVER['REQUEST_METHOD']  = 'GET';
$_SERVER['REQUEST_URI']     = '/';
$_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';

tests_add_filter(
	'muplugins_loaded',
	static function () use ( $probe_plugin, $probe_pro ) {
		require $probe_plugin . '/wedocs.php';

		if ( '' !== $probe_pro ) {
			require $probe_pro . '/wedocs-pro.php';
		}
	}
);

// Same theme as tests/bootstrap.php, and no request leaves the machine.
tests_add_filter( 'pre_option_template', '_wedocs_probe_theme' );
tests_add_filter( 'pre_option_stylesheet', '_wedocs_probe_theme' );
tests_add_filter( 'pre_http_request', '_wedocs_probe_no_http' );

function _wedocs_probe_theme() {
	return 'twentytwentyfive';
}

function _wedocs_probe_no_http() {
	return new WP_Error( 'probe', 'No HTTP requests from the probe.' );
}

require ABSPATH . 'wp-settings.php';

// A REST request builds its server after init; routes are added on that hook.
if ( 'rest' === $probe_context ) {
	rest_get_server();
}

/**
 * Name of a callback when the plugin's own code defines it, otherwise null.
 *
 * Bundled libraries (vendor/, lib/, dependencies/) and tests/ are not the plugin's own code.
 */
function _wedocs_probe_callback_name( $callback, $plugin_dir ) {
	if ( '' === $plugin_dir ) {
		return null;
	}

	// WordPress hooks some admin functions before their file is loaded.
	if ( ! is_callable( $callback ) ) {
		return null;
	}

	if ( is_string( $callback ) && false !== strpos( $callback, '::' ) ) {
		$callback = explode( '::', $callback );
	} elseif ( is_object( $callback ) && ! $callback instanceof Closure ) {
		$callback = [ $callback, '__invoke' ];
	}

	if ( is_array( $callback ) ) {
		$reflection = new ReflectionMethod( $callback[0], $callback[1] );
		$name       = $reflection->getDeclaringClass()->getName() . '::' . $callback[1];
	} else {
		$reflection = new ReflectionFunction( $callback );
		$name       = $reflection->getName();
	}

	$file = (string) $reflection->getFileName();

	if ( 0 !== strpos( $file, $plugin_dir . '/' ) || preg_match( '#^/(vendor|lib|tests|dependencies)/#', substr( $file, strlen( $plugin_dir ) ) ) ) {
		return null;
	}

	if ( $callback instanceof Closure ) {
		$name = '{closure} ' . substr( $file, strlen( $plugin_dir ) + 1 ) . ':' . $reflection->getStartLine();
	}

	return $name;
}

echo "[hooks: {$probe_context}]\n";

$probe_lines = [];

foreach ( $wp_filter as $probe_hook => $probe_callbacks_of_hook ) {
	// Some hook names hold a plugin's folder, which differs between two copies.
	$probe_label = str_replace( [ ltrim( $probe_pro, '/' ) ?: '<pro>', ltrim( $probe_plugin, '/' ) ], [ '<pro>', '<plugin>' ], $probe_hook );

	foreach ( $probe_callbacks_of_hook->callbacks as $probe_priority => $probe_callbacks ) {
		foreach ( $probe_callbacks as $probe_callback ) {
			$probe_name = _wedocs_probe_callback_name( $probe_callback['function'], $probe_plugin );

			if ( null === $probe_name ) {
				$probe_name = _wedocs_probe_callback_name( $probe_callback['function'], $probe_pro );
			}

			if ( null !== $probe_name ) {
				$probe_lines[ $probe_label ][] = "{$probe_label} {$probe_priority} {$probe_name}\n";
			}
		}
	}
}

// Hooks by name; inside a hook the order stays the one WordPress calls them in.
ksort( $probe_lines );
echo implode( '', array_merge( ...array_values( $probe_lines ) ) );

echo "[facade: {$probe_context}]\n";

$probe_values = [
	'get_class( wedocs() )' => get_class( wedocs() ),
	'WeDocs::init()'        => WeDocs::init() === wedocs() ? 'same object as wedocs()' : 'another object',
	'WeDocs::VERSION'       => WeDocs::VERSION,
];

$probe_keys = [ 'post_type', 'doc_visibility', 'doc_trash', 'admin', 'frontend', 'ajax', 'api', 'analytics', 'assets', 'migrate', 'upgrader', 'capability', 'templates', 'elementor', 'dokan_vendor_dashboard' ];

foreach ( $probe_keys as $probe_key ) {
	// A class that was not started in this context answers null, with a warning.
	$probe_value = @wedocs()->$probe_key; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged

	$probe_values[ "wedocs()->{$probe_key}" ] = is_object( $probe_value ) ? get_class( $probe_value ) : var_export( $probe_value, true );
}

foreach ( [ 'plugin_url', 'plugin_path', 'template_path', 'theme_dir_path' ] as $probe_method ) {
	$probe_values[ "wedocs()->{$probe_method}()" ] = wedocs()->$probe_method();
}

foreach ( [ 'plugin_url', 'plugin_path', 'theme_dir_path' ] as $probe_property ) {
	$probe_values[ "wedocs()->{$probe_property}" ] = wedocs()->$probe_property;
}

foreach ( [ 'WEDOCS_VERSION', 'WEDOCS_FILE', 'WEDOCS_PATH', 'WEDOCS_URL', 'WEDOCS_ASSETS', 'WEDOCS_PROMO_KEY', 'WEDOCS_PROMO_URL', 'WEDOCS_LOGO_URL' ] as $probe_constant ) {
	$probe_values[ $probe_constant ] = defined( $probe_constant ) ? constant( $probe_constant ) : 'not defined';
}

foreach ( $probe_values as $probe_label => $probe_value ) {
	// The two copies live in different folders; that difference is not behaviour.
	echo $probe_label . ' = ' . str_replace( $probe_plugin, '<plugin>', (string) $probe_value ) . "\n";
}

if ( '' !== $probe_pro ) {
	echo "[pro]\n";
	echo 'WEDOCS_PRO_VERSION = ' . ( defined( 'WEDOCS_PRO_VERSION' ) ? WEDOCS_PRO_VERSION : 'not defined' ) . "\n";
	echo 'wedocs_is_pro_active() = ' . var_export( wedocs_is_pro_active(), true ) . "\n";
}

if ( '' !== $probe_first ) {
	$probe_unprefixed = new ReflectionClass( 'League\Container\Container' );

	echo "[clash]\n";
	echo 'League\Container\Container is loaded from ' . $probe_unprefixed->getFileName() . "\n";
	echo 'wedocs_get_container() = ' . ( function_exists( 'wedocs_get_container' ) ? get_class( wedocs_get_container() ) : 'not defined' ) . "\n";
	echo 'wedocs_loaded fired ' . did_action( 'wedocs_loaded' ) . " time(s)\n";
}
