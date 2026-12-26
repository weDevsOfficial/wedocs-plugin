<?php

namespace WeDevs\WeDocs\Frontend;

/**
 * The kit of the site frontend in PHP: the parts of src/frontend/kit that the
 * first screen needs, with the same elements, classes and text.
 *
 * Change a part here and there together.
 *
 * @since WEDOCS_SINCE
 */
final class Kit {

    /**
     * Drawings of the icons, as in src/frontend/kit/Icon.tsx.
     *
     * @var array<string, string>
     */
    const ICONS = [
        'search'  => 'M21 21l-4.35-4.35M19 11a8 8 0 1 1-16 0 8 8 0 0 1 16 0z',
        'chevron' => 'M6 9l6 6 6-6',
        'prev'    => 'M15 18l-6-6 6-6',
        'next'    => 'M9 18l6-6-6-6',
        'info'    => 'M12 16v-4M12 8h.01M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0z',
        'doc'     => 'M14 3v5h5M9 13h6M9 17h4M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z',
    ];

    /**
     * An icon. It is decoration: what it stands next to has the name.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $name Name in ICONS.
     *
     * @return Html
     */
    public static function icon( string $name ): Html {
        return Html::el(
            'svg',
            [
                'class'       => "wedocs-fe-icon wedocs-fe-icon--$name",
                'viewBox'     => '0 0 24 24',
                'aria-hidden' => 'true',
            ],
            Html::el( 'path', [ 'd' => self::ICONS[ $name ] ] )
        );
    }

    /**
     * The icon of a doc. It is decoration, too.
     *
     * @since WEDOCS_SINCE
     *
     * @param array[] $shapes See Icons::shapes().
     *
     * @return Html
     */
    public static function drawing( array $shapes ): Html {
        return Html::el(
            'svg',
            [
                'class'       => 'wedocs-fe-icon wedocs-fe-icon--doc',
                'viewBox'     => '0 0 24 24',
                'aria-hidden' => 'true',
            ],
            // The tag is from our own list, never from data.
            array_map( static fn( $shape ) => Html::el( $shape[0], $shape[1] ), $shapes )
        );
    }

    /**
     * Class list of a button.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $variant primary, secondary or ghost.
     * @param string $extra   More classes.
     *
     * @return string
     */
    public static function button_class( string $variant, string $extra = '' ): string {
        return trim( "wedocs-fe-btn wedocs-fe-btn--$variant $extra" );
    }

    /**
     * The attributes that open a link in a new tab.
     *
     * @since WEDOCS_SINCE
     *
     * @param bool $new_tab Whether it does.
     *
     * @return array
     */
    public static function target( bool $new_tab ): array {
        return $new_tab ? [
            'target' => '_blank',
            'rel'    => 'noopener noreferrer',
        ] : [];
    }

    /**
     * What a pagination shows: the first and the last page, and the ones around the current.
     *
     * @since WEDOCS_SINCE
     *
     * @param int      $page  Current page.
     * @param int      $pages Number of pages.
     * @param callable $url   Gets the address of a page number.
     *
     * @return array|null Null when there is one page.
     */
    public static function pagination_data( int $page, int $pages, callable $url ): ?array {
        if ( $pages < 2 ) {
            return null;
        }

        // An address may hold what a visitor put into this one: no shortcode may start in it.
        $address = static fn( $number ) => str_replace( [ '[', ']' ], [ '%5B', '%5D' ], esc_url_raw( $url( $number ) ) );
        $items   = [];

        foreach ( array_unique( array_merge( [ 1 ], range( max( 1, $page - 1 ), min( $pages, $page + 1 ) ), [ $pages ] ) ) as $number ) {
            // `page` 0 stands for the ones left out in between.
            if ( $items && $number > end( $items )['page'] + 1 ) {
                $items[] = [ 'page' => 0 ];
            }

            $items[] = [
                'page' => $number,
                'url'  => $address( $number ),
            ];
        }

        return [
            'page'  => $page,
            'items' => $items,
            'prev'  => $page > 1 ? $address( $page - 1 ) : '',
            'next'  => $page < $pages ? $address( $page + 1 ) : '',
            'text'  => [
                'label' => Html::plain( __( 'Pagination', 'wedocs' ) ),
                'prev'  => Html::plain( __( 'Previous', 'wedocs' ) ),
                'next'  => Html::plain( __( 'Next', 'wedocs' ) ),
                /* translators: 1: current page, 2: number of pages. */
                'info'  => Html::plain( sprintf( __( 'Page %1$d of %2$d', 'wedocs' ), $page, $pages ) ),
            ],
        ];
    }

    /**
     * Page numbers. Every one of them is a link.
     *
     * @since WEDOCS_SINCE
     *
     * @param array|null $data    See pagination_data().
     * @param string     $test_id Test id, unique on the page.
     *
     * @return Html|null
     */
    public static function pagination( ?array $data, string $test_id ): ?Html {
        if ( ! $data ) {
            return null;
        }

        $items = [];

        foreach ( $data['items'] as $item ) {
            $current = $item['page'] === $data['page'];
            $items[] = Html::el(
                'li',
                [ 'class' => 'wedocs-fe-pages__item' ],
                $item['page']
                    ? Html::el(
                        'a',
                        [
                            'class'        => 'wedocs-fe-page' . ( $current ? ' wedocs-fe-page--current' : '' ),
                            'href'         => $item['url'],
                            'aria-current' => $current ? 'page' : null,
                            'data-testid'  => "$test_id-page-{$item['page']}",
                        ],
                        $item['page']
                    )
                    : '…'
            );
        }

        return Html::el(
            'nav',
            [
                'class'       => 'wedocs-fe-pagination wedocs-pagination',
                'aria-label'  => $data['text']['label'],
                'data-testid' => $test_id,
            ],
            self::pagination_step( 'prev', $data, $test_id ),
            Html::el( 'ul', [ 'class' => 'wedocs-fe-pages' ], $items ),
            Html::el(
                'span',
                [
                    'class'       => 'wedocs-fe-pagination__info wedocs-pagination__info',
                    'data-testid' => "$test_id-info",
                ],
                $data['text']['info']
            ),
            self::pagination_step( 'next', $data, $test_id )
        );
    }

    /**
     * The link to the page before or after, plain text when there is none.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $step    prev or next.
     * @param array  $data    See pagination_data().
     * @param string $test_id Test id of the pagination.
     *
     * @return Html
     */
    private static function pagination_step( string $step, array $data, string $test_id ): Html {
        $url   = $data[ $step ];
        $icon  = self::icon( $step );
        $label = Html::el( 'span', [ 'class' => 'wedocs-fe-btn__label' ], $data['text'][ $step ] );

        return Html::el(
            $url ? 'a' : 'span',
            [
                'class'       => self::button_class( 'secondary', "wedocs-pagination__$step" . ( $url ? '' : ' wedocs-fe-btn--off wedocs-pagination__disabled' ) ),
                'href'        => $url ? $url : null,
                'data-testid' => "$test_id-$step",
            ],
            'prev' === $step ? [ $icon, $label ] : [ $label, $icon ]
        );
    }
}
