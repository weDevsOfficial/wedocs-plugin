<?php
/**
 * Checks an unpacked release for what would break the sites that install it.
 *
 *   php bin/check-package.php <folder of the plugin>
 *
 * Exit 1 with a list when something is wrong. bin/build.sh runs it on what it
 * is about to zip, and the deploy runs it on what wordpress.org gives out.
 *
 * Versions 2.2.2, 2.2.5 and 2.2.6 of weDocs went out without any built file, and
 * 2.2.3 registered one of its 18 blocks. Each needed a hotfix. The script is the
 * same in weDocs and weDocs Pro.
 */

$root = rtrim( $argv[1] ?? '', '/' );

if ( ! is_dir( $root ) || ! glob( "$root/*.php" ) ) {
    fwrite( STDERR, "usage: php bin/check-package.php <folder of the plugin>\n" );
    exit( 2 );
}

$wrong = [];
$is_ok = static fn( string $file ): bool => is_file( $file ) && filesize( $file ) > 0;
$files = [];

foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) ) as $file ) {
    $files[] = substr( $file->getPathname(), strlen( $root ) + 1 );
}

// Subversion leaves these out when wordpress.org gets the files, and says nothing.
foreach ( $files as $file ) {
    if ( preg_match( '#\.(o|lo|la|al|so|a|pyc|pyo|rej|swp)$|~$|(^|/)(\.libs|__pycache__|\.?\#.*)(/|$)#', $file ) ) {
        $wrong[] = "$file would be left out by Subversion";
    }
}

// Papers for developers stay in the repository.
if ( is_dir( "$root/docs" ) ) {
    $wrong[] = 'docs/ is for developers and does not ship';
}

$own  = array_filter( $files, static fn( $file ) => ! preg_match( '#(^|/)(vendor|lib|dependencies|node_modules)/#', $file ) );
$code = '';

foreach ( $own as $file ) {
    if ( '.php' === substr( $file, -4 ) ) {
        // Without the comments: a block that is switched off stands in one.
        foreach ( token_get_all( (string) file_get_contents( "$root/$file" ) ) as $token ) {
            $code .= is_array( $token ) ? ( in_array( $token[0], [ T_COMMENT, T_DOC_COMMENT ], true ) ? ' ' : $token[1] ) : $token;
        }
    }
}

// Every file of ours that the code names. wp-admin/includes is WordPress's own.
preg_match_all( '#(?<!wp-admin)[\'"/]((?:assets|templates|includes|lib)/[\w./-]+\.(?:js|css|php|json|html|svg|png|woff2))[\'"]#', $code, $named );

// And the ones it names from the folder assets on.
preg_match_all( '#[\'"]/?(dist/[\w./-]+\.(?:js|css|php))[\'"]#', $code, $of_assets );
$named = array_unique( array_merge( $named[1], preg_filter( '/^/', 'assets/', $of_assets[1] ) ) );

foreach ( $named as $file ) {
    if ( ! $is_ok( "$root/$file" ) ) {
        $wrong[] = "$file is named in the code and missing";
    }
}

// The blocks the code registers, and all the files of each.
preg_match_all( '#assets/(?:dist|build)/blocks/(\w+)[\'"]#', $code, $registered );
$registered = array_unique( $registered[1] );
$folders    = array_map( 'dirname', glob( "$root/assets/{dist,build}/blocks/*/block.json", GLOB_BRACE ) );
$built      = array_map( 'basename', $folders );

foreach ( array_diff( $registered, $built ) as $block ) {
    $wrong[] = "block $block is registered and missing";
}

// AdvanceContributors was never finished, and stands in a comment.
foreach ( array_diff( $built, $registered, [ 'AdvanceContributors' ] ) as $block ) {
    $wrong[] = "block $block is in the package, and the code does not register it";
}

foreach ( $folders as $folder ) {
    $block = basename( $folder );
    $data  = json_decode( (string) file_get_contents( "$folder/block.json" ), true );

    if ( empty( $data['name'] ) ) {
        $wrong[] = "block $block has a broken block.json";
        continue;
    }

    foreach ( [ 'editorScript', 'script', 'viewScript', 'viewScriptModule', 'editorStyle', 'style', 'viewStyle', 'render' ] as $key ) {
        foreach ( (array) ( $data[ $key ] ?? [] ) as $value ) {
            if ( 0 !== strpos( $value, 'file:' ) ) {
                continue;
            }

            $file = $folder . '/' . ltrim( substr( $value, 5 ), './' );

            if ( ! $is_ok( $file ) ) {
                $wrong[] = "block $block: its $key " . basename( $file ) . ' is missing';
            } elseif ( '.js' === substr( $file, -3 ) && ! $is_ok( substr( $file, 0, -3 ) . '.asset.php' ) ) {
                // WordPress does not register the script without it.
                $wrong[] = "block $block: " . basename( $file, '.js' ) . '.asset.php is missing';
            }
        }
    }
}

if ( ! $is_ok( "$root/vendor/autoload.php" ) && false !== strpos( $code, 'vendor/autoload.php' ) ) {
    $wrong[] = 'vendor/autoload.php is missing';
}

if ( $wrong ) {
    fwrite( STDERR, count( $wrong ) . " things are wrong with this package:\n- " . implode( "\n- ", array_slice( $wrong, 0, 40 ) ) . "\n" );
    exit( 1 );
}

printf( "package ok: %d files, %d blocks, %d files named in the code\n", count( $files ), count( $registered ), count( $named ) );
