<?php

namespace WeDevs\WeDocs\Frontend;

/**
 * The icons a doc or a section can have, from two sets. A doc stores the name
 * only: `rocket` is the one of Lucide, `hugeicons:rocket` that of Hugeicons.
 *
 * @since WEDOCS_SINCE
 */
final class Icons {

    /**
     * What stands before the name of an icon of Hugeicons.
     *
     * @var string
     */
    const HUGEICONS = 'hugeicons:';

    /**
     * Icons by name: the words that find one, and its shapes.
     *
     * @var array<string, array{0: string, 1: array[]}>|null
     */
    private static $list = null;

    /**
     * Get every icon, those of Lucide first.
     *
     * @since WEDOCS_SINCE
     *
     * @return array<string, array{0: string, 1: array[]}>
     */
    public static function all(): array {
        if ( null === self::$list ) {
            self::$list = require __DIR__ . '/icon-list.php';

            foreach ( require __DIR__ . '/icon-list-hugeicons.php' as $name => $shapes ) {
                self::$list[ self::HUGEICONS . $name ] = [ self::$list[ $name ][0], $shapes ];
            }
        }

        return self::$list;
    }

    /**
     * Whether there is an icon of a name.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $name Name.
     *
     * @return bool
     */
    public static function has( string $name ): bool {
        return isset( self::all()[ $name ] );
    }

    /**
     * Get the shapes of an icon, for Kit::drawing() and for React.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $name Name, '' for no icon.
     *
     * @return array[] Tag and attributes of each, none for a name that is not there.
     */
    public static function shapes( string $name ): array {
        return '' === $name ? [] : ( self::all()[ $name ][1] ?? [] );
    }
}
