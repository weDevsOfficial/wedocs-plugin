<?php
/**
 * Architecture rules of this plugin that a script can check.
 *
 *   php tests/contracts/architecture.php          check the plugin
 *   php tests/contracts/architecture.php <dir>    check another folder
 *
 * Exit 1 when a rule is broken. The rule today: no file may name a League\ or
 * Psr\Container class that is not the plugin's own prefixed copy under
 * WeDevs\WeDocs\ThirdParty\Packages\. Another plugin on the site may load a
 * different version of those libraries under their real names, and whichever
 * loads first would win.
 */

if ( 'cli' !== PHP_SAPI ) {
    exit( 1 );
}

// PHP 8 reads a namespaced name as one token; older PHP would let names through.
if ( PHP_VERSION_ID < 80000 ) {
    fwrite( STDERR, "This check needs PHP 8.0 or newer.\n" );
    exit( 2 );
}

$root = realpath( $argv[1] ?? dirname( __DIR__, 2 ) );

if ( ! $root ) {
    fwrite( STDERR, "usage: php tests/contracts/architecture.php [<dir>]\n" );
    exit( 2 );
}

// Bundled libraries and the tests (which hold a fake unprefixed class) are not checked.
$skip     = '#/(vendor|node_modules|dependencies|tests|lib|languages|assets/build|includes/Appsero|\.git)/#';
$failed   = false;
$iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );

foreach ( $iterator as $file ) {
    $path = str_replace( '\\', '/', $file->getPathname() );

    if ( 'php' !== $file->getExtension() || preg_match( $skip, substr( $path, strlen( $root ) ) ) ) {
        continue;
    }

    foreach ( token_get_all( file_get_contents( $path ) ) as $token ) {
        // Comments may name the libraries; code and strings may not.
        if ( ! is_array( $token ) || in_array( $token[0], [ T_COMMENT, T_DOC_COMMENT, T_INLINE_HTML ], true ) ) {
            continue;
        }

        // A name that starts with League\ or Psr\Container, so not one inside the prefix.
        if ( preg_match( '/(?<![A-Za-z0-9_\\\\])\\\\*(League\\\\+[A-Za-z]|Psr\\\\+Container\b)/', $token[1] ) ) {
            echo 'UNPREFIXED ' . substr( $path, strlen( $root ) + 1 ) . ':' . $token[2] . ' ' . trim( $token[1] ) . "\n";
            $failed = true;
        }
    }
}

echo $failed ? "Use the copy under WeDevs\\WeDocs\\ThirdParty\\Packages\\ instead.\n" : "architecture ok\n";

exit( $failed ? 1 : 0 );
