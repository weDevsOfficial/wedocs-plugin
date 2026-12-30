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
 * In includes/Models, Stores, Services and REST, and in the files that
 * architecture_layer_of() holds to the rules of one of these layers. Not judged:
 * the Elementor widgets, the installer, the widget and the walker of WordPress,
 * and functions.php, whose functions are for themes and other plugins:
 *
 * DATA: only Stores/ touches WP_Query, get_posts(), terms, meta, options,
 * transients and $wpdb.
 * NEW: no class of Stores/, Services/ or REST/ is built with `new`; the service
 * providers bind them.
 * LAYER: a controller, or a class that draws, uses services, a service uses
 * stores, never the other way and never past the one in between.
 * HOOK: no constructor adds a hook or a shortcode; register_hooks() does.
 *
 * What has to break a rule is in $exceptions, with the reason.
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

// What talks to the browser. A service or a store works without it.
$outside = [ 'REST', 'API', 'Ajax', 'Admin', 'Frontend', 'Shortcode', 'Elementor', 'Dokan' ];

// What each layer may not name.
$layers = [
    'Models'   => array_merge( [ 'Stores', 'Services' ], $outside ),
    'Stores'   => array_merge( [ 'Services' ], $outside ),
    'Services' => $outside,
    'REST'     => [ 'Stores' ],
];

$data_access = '/^(wp_query|wp_term_query|get_posts|get_pages|get_children|query_posts|get_terms|(get|add|update|delete)_(metadata|(post|term|user|comment)_meta|(site_|network_)?option)|(get|set|delete)_(site_)?transient)$/i';

// "RULE file name" as patterns, and why it stays.
$exceptions = [
    '#^LAYER includes/Services/DocTemplates\.php WeDevs\\\\WeDocs\\\\Frontend\\\\(Colors|Templates\\\\\w+)$#' => 'It is the list of the templates, and each is a class that draws. weDocs Pro adds its own here.',
    '#^LAYER includes/Services/DocsHome\.php WeDevs\\\\WeDocs\\\\Frontend\\\\Icons$#'                     => 'The list of the icons by their names. It draws nothing.',
    '#^LAYER includes/Services/Search\.php WeDevs\\\\WeDocs\\\\Elementor\\\\Widgets\\\\DocsGrid$#'         => 'The cards of the next page look like the ones the widget has drawn. The widgets stay as they are.',
    '#^DATA includes/Upgrader/Upgrades/V_\w+\.php #'                                                => 'The change of the data of one release, for what that release had stored. It is not touched again.',
];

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
 * The layer whose rules a file is held to, or '' for a file that is not judged.
 */
function architecture_layer_of( $name ) {
    if ( preg_match( '#^includes/(Models|Stores|Services|REST)/#', $name, $match ) ) {
        return $match[1];
    }

    // They answer a request or draw something: the rules of a controller.
    if ( preg_match( '#^includes/((Admin|API|Dokan|Frontend|Theme)/|(Admin|Ajax|API|Assets|Frontend|Shortcode|Theme_Support)\.php$)#', $name ) ) {
        return 'REST';
    }

    // They tell WordPress what weDocs has: the rules of a service.
    return preg_match( '#^includes/((Templates|Upgrader)/|(Capability|Post_Types)\.php$)#', $name ) ? 'Services' : '';
}

/**
 * The layering rules one file breaks, as "RULE line name".
 */
function architecture_layers( $layer, array $tokens, array $layers, $data_access, array $services ) {
    $broken = [];
    $names  = [ T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED ];
    $before = null;
    // Open braces since the constructor began, null outside of it.
    $depth  = null;

    foreach ( $tokens as $token ) {
        $id = is_array( $token ) ? $token[0] : $token;

        if ( T_FUNCTION === $before && T_STRING === $id && '__construct' === strtolower( $token[1] ) ) {
            $depth = 0;
        } elseif ( null !== $depth && in_array( $id, [ '{', T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES ], true ) ) {
            ++$depth;
        } elseif ( null !== $depth && ( ( '}' === $id && 0 === --$depth ) || ( ';' === $id && 0 === $depth ) ) ) {
            $depth = null;
        }

        if ( $depth && T_STRING === $id && preg_match( '/^add_(action|filter|shortcode)$/i', $token[1] ) ) {
            $broken[] = [ 'HOOK', $token[2], $token[1] ];
        }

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

    $layer = architecture_layer_of( $name );

    foreach ( $layer ? architecture_layers( $layer, $tokens, $layers, $data_access, $services ) : [] as $broken ) {
        foreach ( array_keys( $exceptions ) as $exception ) {
            if ( preg_match( $exception, $broken[0] . " $name " . $broken[2] ) ) {
                continue 2;
            }
        }

        echo $broken[0] . " $name:" . $broken[1] . ' ' . $broken[2] . "\n";
        $failed = true;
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
