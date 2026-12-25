<?php
/**
 * Load wedocs.php on a site that cannot run weDocs, and check it fails closed.
 *
 *   php tests/support/guard-runner.php <php|wp|no-vendor|no-lib>
 *
 *   php        PHP below the floor: run this one with an old PHP binary (7.4).
 *   wp         WordPress below the floor.
 *   no-vendor  vendor/autoload.php is missing.
 *   no-lib     lib/packages is missing.
 *
 * WordPress is replaced by the few functions below. wedocs.php may call nothing
 * else before its checks pass, so any other call ends the run with a fatal
 * error. Exit 0 when every expectation holds, 1 otherwise. The file itself must
 * stay valid PHP 7.4.
 *
 * @package WeDocs
 */

if ( 'cli' !== PHP_SAPI ) {
	exit( 1 );
}

$guard_scenario = isset( $argv[1] ) ? $argv[1] : '';
$guard_plugin   = dirname( __DIR__, 2 );
$wp_version     = '7.2';

if ( 'php' === $guard_scenario ) {
	if ( PHP_VERSION_ID >= 80000 ) {
		fwrite( STDERR, 'Run the "php" scenario with a PHP older than 8.0, this is ' . PHP_VERSION . ".\n" );
		exit( 2 );
	}
} elseif ( 'wp' === $guard_scenario ) {
	$wp_version = '6.5';
} elseif ( 'no-vendor' === $guard_scenario || 'no-lib' === $guard_scenario ) {
	// A copy of the main file in a folder that lacks what the scenario names.
	$guard_plugin = sys_get_temp_dir() . '/wedocs-guard-' . getmypid() . '/wedocs';
	mkdir( $guard_plugin . '/vendor', 0777, true );
	copy( dirname( __DIR__, 2 ) . '/wedocs.php', $guard_plugin . '/wedocs.php' );

	if ( 'no-lib' === $guard_scenario ) {
		file_put_contents( $guard_plugin . '/vendor/autoload.php', "<?php\n" );
	}

	register_shutdown_function(
		static function () use ( $guard_plugin ) {
			array_map( 'unlink', glob( $guard_plugin . '/{wedocs.php,vendor/autoload.php}', GLOB_BRACE ) );
			rmdir( $guard_plugin . '/vendor' );
			rmdir( $guard_plugin );
			rmdir( dirname( $guard_plugin ) );
		}
	);
} else {
	fwrite( STDERR, "usage: php guard-runner.php <php|wp|no-vendor|no-lib>\n" );
	exit( 2 );
}

define( 'ABSPATH', __DIR__ . '/' );

$guard_hooks       = [];
$guard_can         = false;
$guard_ajax        = false;
$guard_deactivated = [];

function add_action( $hook, $callback ) {
	$GLOBALS['guard_hooks'][ $hook ][] = $callback;
}

function current_user_can( $capability ) {
	return 'activate_plugins' === $capability && $GLOBALS['guard_can'];
}

function wp_doing_ajax() {
	return $GLOBALS['guard_ajax'];
}

function __( $text ) {
	return $text;
}

function esc_html( $text ) {
	return htmlspecialchars( $text, ENT_QUOTES );
}

function esc_html__( $text ) {
	return esc_html( $text );
}

function plugin_basename( $file ) {
	return basename( dirname( $file ) ) . '/' . basename( $file );
}

function deactivate_plugins( $plugin ) {
	$GLOBALS['guard_deactivated'][] = $plugin;
}

/**
 * Run the callbacks the guard queued on a hook and return what they printed.
 */
function guard_fire( $hook ) {
	ob_start();

	foreach ( $GLOBALS['guard_hooks'][ $hook ] as $callback ) {
		$callback();
	}

	return ob_get_clean();
}

function guard_expect( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL {$GLOBALS['guard_scenario']}: {$message}\n" );
		exit( 1 );
	}
}

require $guard_plugin . '/wedocs.php';

$guard_environment = in_array( $guard_scenario, [ 'php', 'wp' ], true );

// Nothing that says "weDocs is running" exists.
guard_expect( ! class_exists( 'WeDocs', false ), 'the WeDocs class is declared' );
guard_expect( ! function_exists( 'wedocs' ), 'the wedocs() function is declared' );
guard_expect( ! defined( 'WEDOCS_VERSION' ), 'WEDOCS_VERSION is defined' );
guard_expect( ! class_exists( 'Composer\Autoload\ClassLoader', false ), 'the Composer autoloader was loaded' );

// Only the notice is hooked, plus the switch-off when the site is below the floor.
guard_expect(
	array_keys( $guard_hooks ) === ( $guard_environment ? [ 'admin_notices', 'admin_init' ] : [ 'admin_notices' ] ),
	'hooks added: ' . implode( ', ', array_keys( $guard_hooks ) )
);

if ( $guard_environment ) {
	guard_fire( 'admin_init' );
	guard_expect( [] === $guard_deactivated, 'a user who gets no notice switches the plugin off' );
}

// The notice is for people who can act on it.
guard_expect( '' === guard_fire( 'admin_notices' ), 'a user who cannot manage plugins sees the notice' );

$guard_can    = true;
$guard_notice = guard_fire( 'admin_notices' );
$guard_needle = [
	'php'       => 'weDocs needs PHP 8.0 or newer, and this site runs PHP ' . PHP_VERSION,
	'wp'        => 'weDocs needs WordPress 6.6 or newer, and this site runs WordPress 6.5',
	'no-vendor' => 'weDocs could not start because some of its files are missing',
	'no-lib'    => 'weDocs could not start because some of its files are missing',
];

guard_expect( false !== strpos( $guard_notice, $guard_needle[ $guard_scenario ] ), 'notice text: ' . $guard_notice );
guard_expect( 0 === strpos( $guard_notice, '<div class="notice notice-error"><p>' ), 'notice markup: ' . $guard_notice );

if ( $guard_environment ) {
	$guard_ajax = true;
	guard_fire( 'admin_init' );
	guard_expect( [] === $guard_deactivated, 'an admin-ajax request, which shows no notice, switches the plugin off' );

	$guard_ajax = false;
	guard_fire( 'admin_init' );
	guard_expect( [ plugin_basename( $guard_plugin . '/wedocs.php' ) ] === $guard_deactivated, 'deactivated: ' . implode( ', ', $guard_deactivated ) );
}

echo "OK {$guard_scenario}: no fatal error, weDocs not loaded, " . implode( ' + ', array_keys( $guard_hooks ) ) . " hooked\n";
echo trim( strip_tags( $guard_notice ) ) . "\n";
