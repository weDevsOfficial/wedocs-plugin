<?php
/**
 * Architecture rules of this plugin that a script can check.
 *
 *   php tests/contracts/architecture.php          check the plugin
 *   php tests/contracts/architecture.php <dir>    check another folder
 *
 * Exit 1 when a rule is broken. The rules today:
 *
 * UNPREFIXED: no file may name a League\ or Psr\Container class that is not the
 * plugin's own prefixed copy under WeDevs\WeDocs\ThirdParty\Packages\. Another
 * plugin on the site may load a different version of those libraries under their
 * real names, and whichever loads first would win.
 *
 * In includes/Models, Stores, Services and REST, the folders of the rewrite, and
 * includes/Ajax.php, which is held to the rules of a controller; the files
 * written before the rewrite are not judged:
 *
 * DATA: only Stores/ touches WP_Query, get_posts(), meta, options and $wpdb.
 * NEW: no class of Stores/, Services/ or REST/ is built with `new`; the service
 * providers bind them.
 * LAYER: a controller uses services, a service uses stores, never the other way
 * and never past the one in between.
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
$skip     = '#/(vendor|node_modules|dependencies|tests|lib|languages|assets/dist|includes/Appsero|\.git)/#';
$failed   = false;

// What each layer may not name.
$layers = [
    'Models'   => [ 'Stores', 'Services', 'REST' ],
    'Stores'   => [ 'Services', 'REST' ],
    'Services' => [ 'REST' ],
    'REST'     => [ 'Stores' ],
];

$data_access = '/^(wp_query|get_posts|get_pages|get_children|query_posts|(get|add|update|delete)_(metadata|(post|term|user|comment)_meta|(site_|network_)?option))$/i';

// Class names that only a provider may build.
$services = [];

foreach ( [ 'Stores', 'Services', 'REST' ] as $folder ) {
    if ( ! is_dir( "$root/includes/$folder" ) ) {
        continue;
    }

    foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( "$root/includes/$folder", FilesystemIterator::SKIP_DOTS ) ) as $file ) {
        $services[] = strtolower( $file->getBasename( '.php' ) );
    }
}

/**
 * The layering rules one file breaks, as "RULE line name".
 */
function architecture_layers( $layer, array $tokens, array $layers, $data_access, array $services ) {
    $broken = [];
    $names  = [ T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED ];
    $before = null;

    foreach ( $tokens as $token ) {
        $id = is_array( $token ) ? $token[0] : $token;

        if ( in_array( $id, [ T_WHITESPACE, T_COMMENT, T_DOC_COMMENT, T_INLINE_HTML ], true ) ) {
            continue;
        }

        if ( 'Stores' !== $layer ) {
            $method = in_array( $before, [ T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_CONST ], true );

            if (
                ( T_VARIABLE === $id && '$wpdb' === $token[1] )
                || ( T_CONSTANT_ENCAPSED_STRING === $id && 'wpdb' === trim( $token[1], '\'"' ) )
                || ( in_array( $id, $names, true ) && ! $method && preg_match( $data_access, ltrim( $token[1], '\\' ) ) )
            ) {
                $broken[] = [ 'DATA', $token[2], $token[1] ];
            }
        }

        if ( T_NEW === $before && in_array( $id, $names, true ) && in_array( strtolower( basename( str_replace( '\\', '/', $token[1] ) ) ), $services, true ) ) {
            $broken[] = [ 'NEW', $token[2], $token[1] ];
        }

        if ( in_array( $id, $names, true ) && preg_match( '/(?:^|\\\\)WeDevs\\\\WeDocs\\\\(' . implode( '|', $layers[ $layer ] ) . ')(?:\\\\|$)/i', $token[1] ) ) {
            $broken[] = [ 'LAYER', $token[2], $token[1] ];
        }

        $before = $id;
    }

    return $broken;
}

$iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );

foreach ( $iterator as $file ) {
    $path = str_replace( '\\', '/', $file->getPathname() );

    if ( 'php' !== $file->getExtension() || preg_match( $skip, substr( $path, strlen( $root ) ) ) ) {
        continue;
    }

    $tokens = token_get_all( file_get_contents( $path ) );
    $name   = substr( $path, strlen( $root ) + 1 );

    if ( preg_match( '#^includes/(Models|Stores|Services|REST)/|^includes/Ajax\.php$#', $name, $layer ) ) {
        foreach ( architecture_layers( $layer[1] ?? 'REST', $tokens, $layers, $data_access, $services ) as $broken ) {
            echo $broken[0] . " $name:" . $broken[1] . ' ' . $broken[2] . "\n";
            $failed = true;
        }
    }

    foreach ( $tokens as $token ) {
        // Comments may name the libraries; code and strings may not.
        if ( ! is_array( $token ) || in_array( $token[0], [ T_COMMENT, T_DOC_COMMENT, T_INLINE_HTML ], true ) ) {
            continue;
        }

        // A name that starts with League\ or Psr\Container, so not one inside the prefix.
        if ( preg_match( '/(?<![A-Za-z0-9_\\\\])\\\\*(League\\\\+[A-Za-z]|Psr\\\\+Container\b)/', $token[1] ) ) {
            echo "UNPREFIXED $name:" . $token[2] . ' ' . trim( $token[1] ) . "\n";
            $failed = true;
        }
    }
}

echo $failed ? "The rules are at the top of tests/contracts/architecture.php.\n" : "architecture ok\n";

exit( $failed ? 1 : 0 );
