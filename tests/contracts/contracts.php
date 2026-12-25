<?php
/**
 * Static contract snapshot of this plugin: what other code may depend on.
 *
 *   php tests/contracts/contracts.php snapshot   write tests/contracts/baseline/*.txt
 *   php tests/contracts/contracts.php check      exit 1 when a baseline line is gone
 *
 * A line may only disappear when it is listed in tests/contracts/allowed-removals.txt
 * ("<file>: <line>" followed by "  # reason"). New lines never fail the check.
 * REST routes, shortcodes, post types and taxonomies are recorded at runtime by
 * runtime.php, because their names are built in code.
 */

if ( 'cli' !== PHP_SAPI ) {
    exit( 1 );
}

$root     = dirname( __DIR__, 2 );
$baseline = __DIR__ . '/baseline';
$skip     = '#/(vendor|node_modules|dependencies|tests|lib|languages|assets/build|includes/Appsero|\.git)/#';

/**
 * Every file under the plugin with one of the given extensions.
 */
function contract_files( $root, $skip, array $extensions ) {
    $files    = [];
    $iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );

    foreach ( $iterator as $file ) {
        $path = str_replace( '\\', '/', $file->getPathname() );

        if ( preg_match( $skip, $path ) || ! in_array( $file->getExtension(), $extensions, true ) ) {
            continue;
        }

        $files[] = $path;
    }

    sort( $files );

    return $files;
}

/**
 * Hook calls of one PHP file as "action|filter name argc". A name built from a
 * literal and a variable is recorded as its literal start plus "*".
 */
function contract_php_hooks( $code ) {
    $calls  = [
        'do_action'               => 'action',
        'do_action_ref_array'     => 'action',
        'apply_filters'           => 'filter',
        'apply_filters_ref_array' => 'filter',
    ];
    $tokens = array_values(
        array_filter(
            token_get_all( $code ),
            static function ( $token ) {
                return ! is_array( $token ) || ! in_array( $token[0], [ T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ], true );
            }
        )
    );
    $found  = [];
    $count  = count( $tokens );

    for ( $i = 0; $i < $count - 2; $i++ ) {
        $token = $tokens[ $i ];

        if ( ! is_array( $token ) || T_STRING !== $token[0] || ! isset( $calls[ $token[1] ] ) || '(' !== $tokens[ $i + 1 ] ) {
            continue;
        }

        $before = $i > 0 ? $tokens[ $i - 1 ] : null;

        if ( is_array( $before ) && in_array( $before[0], [ T_FUNCTION, T_OBJECT_OPERATOR, T_DOUBLE_COLON ], true ) ) {
            continue;
        }

        $depth = 0;
        $argc  = 0;
        $first = [];

        for ( $j = $i + 1; $j < $count; $j++ ) {
            $part = is_array( $tokens[ $j ] ) ? $tokens[ $j ][1] : $tokens[ $j ];

            if ( in_array( $part, [ '(', '[', '{' ], true ) ) {
                $depth++;

                if ( 1 === $depth ) {
                    continue;
                }
            } elseif ( in_array( $part, [ ')', ']', '}' ], true ) ) {
                $depth--;

                if ( 0 === $depth ) {
                    break;
                }
            } elseif ( ',' === $part && 1 === $depth ) {
                $argc++;
                continue;
            }

            if ( 0 === $argc ) {
                $first[] = $tokens[ $j ];
            }
        }

        $name = '';

        foreach ( $first as $part ) {
            if ( is_array( $part ) && T_CONSTANT_ENCAPSED_STRING === $part[0] ) {
                $name = trim( $part[1], '\'"' );
            } elseif ( is_array( $part ) && T_ENCAPSED_AND_WHITESPACE === $part[0] ) {
                $name = $part[1];
            }

            if ( '' !== $name ) {
                break;
            }
        }

        if ( '' === $name ) {
            continue;
        }

        if ( count( $first ) > 1 ) {
            $name .= '*';
        }

        $found[] = $calls[ $token[1] ] . ' ' . $name . ' ' . $argc;
    }

    return $found;
}

$lists = [
    'php-hooks'  => [],
    'js-hooks'   => [],
    'ajax'       => [],
    'handles'    => [],
    'options'    => [],
    'meta-keys'  => [],
    'blocks'     => [],
    'functions'  => [],
];

foreach ( contract_files( $root, $skip, [ 'php' ] ) as $file ) {
    $code = file_get_contents( $file );

    $lists['php-hooks'] = array_merge( $lists['php-hooks'], contract_php_hooks( $code ) );

    if ( preg_match_all( '/[\'"]wp_ajax_(nopriv_)?([a-z0-9_]+)[\'"]/', $code, $matches, PREG_SET_ORDER ) ) {
        foreach ( $matches as $match ) {
            $lists['ajax'][] = $match[2] . ( $match[1] ? ' visitors' : ' logged-in' );
        }
    }

    if ( preg_match_all( '/wp_(?:register|enqueue)_(script|style)\(\s*[\'"]([^\'"]+)[\'"]/', $code, $matches, PREG_SET_ORDER ) ) {
        foreach ( $matches as $match ) {
            $lists['handles'][] = $match[1] . ' ' . $match[2];
        }
    }

    if ( preg_match_all( '/(?:get|update|add|delete)_option\(\s*[\'"]([^\'"]+)[\'"]/', $code, $matches ) ) {
        $lists['options'] = array_merge( $lists['options'], $matches[1] );
    }

    if ( preg_match_all( '/(?:get|update|add|delete)_(post|user|term|comment)_meta\([^,;]+,\s*[\'"]([^\'"]+)[\'"]/', $code, $matches, PREG_SET_ORDER ) ) {
        foreach ( $matches as $match ) {
            $lists['meta-keys'][] = $match[1] . ' ' . $match[2];
        }
    }

    // Global functions only: a method is indented.
    if ( preg_match_all( '/^function\s+([a-zA-Z0-9_]+)\s*\(/m', $code, $matches ) ) {
        $lists['functions'] = array_merge( $lists['functions'], $matches[1] );
    }
}

foreach ( contract_files( $root, $skip, [ 'js', 'jsx', 'ts', 'tsx' ] ) as $file ) {
    if ( preg_match_all( '/\b(applyFilters|doAction|addFilter|addAction)\(\s*[\'"`]([^\'"`]+)[\'"`]/', file_get_contents( $file ), $matches, PREG_SET_ORDER ) ) {
        foreach ( $matches as $match ) {
            $lists['js-hooks'][] = $match[1] . ' ' . $match[2];
        }
    }
}

foreach ( contract_files( $root, $skip, [ 'json' ] ) as $file ) {
    if ( 'block.json' !== basename( $file ) ) {
        continue;
    }

    $block = json_decode( file_get_contents( $file ), true );

    if ( ! empty( $block['name'] ) ) {
        $lists['blocks'][] = $block['name'];
    }
}

$mode = $argv[1] ?? '';

if ( 'snapshot' === $mode ) {
    if ( ! is_dir( $baseline ) ) {
        mkdir( $baseline, 0755, true );
    }

    foreach ( $lists as $name => $lines ) {
        $lines = array_unique( $lines );
        sort( $lines );
        file_put_contents( "$baseline/$name.txt", $lines ? implode( "\n", $lines ) . "\n" : '' );
        echo str_pad( $name, 12 ) . count( $lines ) . "\n";
    }

    exit( 0 );
}

if ( 'check' !== $mode ) {
    fwrite( STDERR, "usage: php tests/contracts/contracts.php snapshot|check\n" );
    exit( 2 );
}

$allowed = [];

if ( is_readable( __DIR__ . '/allowed-removals.txt' ) ) {
    foreach ( file( __DIR__ . '/allowed-removals.txt', FILE_IGNORE_NEW_LINES ) as $line ) {
        $allowed[ trim( preg_replace( '/\s+#.*$/', '', $line ) ) ] = true;
    }
}

$failed = false;

foreach ( $lists as $name => $lines ) {
    $file = "$baseline/$name.txt";

    if ( ! is_readable( $file ) ) {
        echo "MISSING BASELINE $name\n";
        $failed = true;
        continue;
    }

    $before = file( $file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES );
    $gone   = array_diff( $before, $lines );
    $new    = array_diff( array_unique( $lines ), $before );

    foreach ( $gone as $line ) {
        if ( isset( $allowed[ "$name: $line" ] ) ) {
            continue;
        }

        echo "REMOVED $name: $line\n";
        $failed = true;
    }

    echo str_pad( $name, 12 ) . count( $before ) . ' in baseline, ' . count( $new ) . " new\n";
}

exit( $failed ? 1 : 0 );
