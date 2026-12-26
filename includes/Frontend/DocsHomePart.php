<?php

namespace WeDevs\WeDocs\Frontend;

/**
 * The docs home, `[wedocs]`. React's drawing is src/frontend/parts/docs-home.
 *
 * @since WEDOCS_SINCE
 */
final class DocsHomePart {

    /**
     * What the part shows, for this drawing and for React.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $args     Arguments of templates/shortcode.php.
     * @param array $articles Articles by the ID of the doc above them, see Services\DocsHome::articles().
     *
     * @return array
     */
    public static function data( array $args, array $articles ): array {
        $columns = min( 4, max( 1, (int) $args['col'] ) );
        // Titles in narrow columns are cut, as in templates/shortcode.php.
        $limit = $columns > 1 ? 60 : 160;
        $docs  = [];

        foreach ( $args['docs'] as $entry ) {
            $sections = [];

            foreach ( $entry['sections'] as $section ) {
                $sections[] = self::entry( $section, $articles, $limit );
            }

            $docs[] = [
                'id'       => $entry['doc']->ID,
                'title'    => Html::plain( $entry['doc']->post_title ),
                'url'      => esc_url_raw( (string) get_permalink( $entry['doc'] ) ),
                'children' => $sections,
            ];
        }

        return [
            'docs'       => $docs,
            'columns'    => $columns,
            // The number that was asked for, as a class for the site's own CSS.
            'col'        => (int) $args['col'],
            'newTab'     => ! empty( $args['open_in_new_tab'] ),
            'open'       => 'on' !== wedocs_get_general_settings( 'collapse_articles', 'off' ),
            'search'     => 'on' === ( $args['enable_search'] ?? '' ) ? [
                'action' => esc_url_raw( home_url( '/' ) ),
                'value'  => str_replace( [ '[', ']' ], '', (string) get_search_query( false ) ),
            ] : null,
            'pagination' => Kit::pagination_data(
                (int) $args['current_page'],
                (int) $args['total_pages'],
                static fn( $page ) => $page > 1 ? add_query_arg( 'wedocs_page', $page ) : remove_query_arg( 'wedocs_page' )
            ),
            'text'       => [
                'more'        => Html::plain( (string) $args['more'] ),
                'empty'       => Html::plain( __( 'This document has no sections yet. Check back later or wait for the author to add content.', 'wedocs' ) ),
                /* translators: %s: title of a section. */
                'toggle'      => Html::plain( __( 'Articles in %s', 'wedocs' ) ),
                'search'      => Html::plain( __( 'Search', 'wedocs' ) ),
                'searchLabel' => Html::plain( _x( 'Search the documentation', 'aria-label', 'wedocs' ) ),
                'placeholder' => Html::plain( _x( 'Search for a topic or question', 'placeholder', 'wedocs' ) ),
            ],
        ];
    }

    /**
     * One section or article with everything below it.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_Post $doc      Section or article.
     * @param array    $articles Articles by the ID of the doc above them.
     * @param int      $limit    Most characters of a title.
     *
     * @return array{id: int, title: string, url: string, children: array[]}
     */
    private static function entry( \WP_Post $doc, array $articles, int $limit ): array {
        return [
            'id'       => $doc->ID,
            'title'    => Html::plain( $doc->post_title, $limit ),
            'url'      => esc_url_raw( (string) get_permalink( $doc ) ),
            'children' => array_map( fn( $child ) => self::entry( $child, $articles, $limit ), array_values( $articles[ $doc->ID ] ?? [] ) ),
        ];
    }

    /**
     * Count the articles below sections, at any depth.
     *
     * @since WEDOCS_SINCE
     *
     * @param array[] $sections Sections, see data().
     *
     * @return int
     */
    public static function count( array $sections ): int {
        $below = array_merge( [], ...array_column( $sections, 'children' ) );

        return $below ? count( $below ) + self::count( $below ) : 0;
    }

    /**
     * Draw the part.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $data See data().
     *
     * @return Html[]
     */
    public static function html( array $data ): array {
        return array_values(
            array_filter(
                [
                    $data['search'] ? self::search( $data ) : null,
                    Html::el(
                        'ul',
                        [
                            'class'       => "wedocs-fe-grid wedocs-fe-grid--{$data['columns']} wedocs-docs-list col-{$data['col']}",
                            'data-testid' => 'wedocs-home-list',
                        ],
                        array_map( fn( $doc ) => self::doc( $doc, $data ), $data['docs'] )
                    ),
                    Kit::pagination( $data['pagination'], 'wedocs-home-pagination' ),
                ]
            )
        );
    }

    /**
     * The search field: a search of the site until React opens the dialog instead.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $data See data().
     *
     * @return Html
     */
    public static function search( array $data ): Html {
        return Html::el(
            'form',
            [
                'class'       => 'wedocs-fe-search',
                'role'        => 'search',
                'method'      => 'get',
                'action'      => $data['search']['action'],
                'data-testid' => 'wedocs-home-search',
            ],
            Kit::icon( 'search' ),
            Html::el(
                'input',
                [
                    'class'       => 'wedocs-fe-search__field',
                    'type'        => 'search',
                    'name'        => 's',
                    'value'       => $data['search']['value'],
                    'placeholder' => $data['text']['placeholder'],
                    'aria-label'  => $data['text']['searchLabel'],
                    'data-testid' => 'wedocs-home-search-field',
                ]
            ),
            Html::el(
                'input',
                [
                    'type'  => 'hidden',
                    'name'  => 'post_type',
                    'value' => 'docs',
                ]
            ),
            Html::el(
                'button',
                [
                    'class'       => Kit::button_class( 'primary' ),
                    'type'        => 'submit',
                    'data-testid' => 'wedocs-home-search-submit',
                ],
                $data['text']['search']
            )
        );
    }

    /**
     * One doc: a card with its sections.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $doc  Doc.
     * @param array $data See data().
     *
     * @return Html
     */
    private static function doc( array $doc, array $data ): Html {
        $target = Kit::target( $data['newTab'] );
        $more   = $data['text']['more'];

        return Html::el(
            'li',
            [
                'class'       => 'wedocs-fe-card wedocs-docs-single',
                'data-testid' => "wedocs-home-doc-{$doc['id']}",
            ],
            Html::el(
                'h3',
                [ 'class' => 'wedocs-fe-card__title' ],
                Html::el( 'span', [ 'class' => 'wedocs-fe-card__icon' ], empty( $doc['icon'] ) ? Kit::icon( 'doc' ) : Kit::drawing( $doc['icon'] ) ),
                Html::el(
                    'a',
                    [
                        'class'       => 'wedocs-fe-card__link',
                        'href'        => $doc['url'],
                        'data-testid' => "wedocs-home-doc-link-{$doc['id']}",
                    ] + $target,
                    $doc['title']
                )
            ),
            $doc['children']
                ? Html::el( 'ul', [ 'class' => 'wedocs-fe-sections wedocs-doc-sections' ], array_map( fn( $section ) => self::section( $section, $data ), $doc['children'] ) )
                : Html::el(
                    'p',
                    [
                        'class'       => 'wedocs-fe-empty',
                        'data-testid' => "wedocs-home-empty-{$doc['id']}",
                    ],
                    Kit::icon( 'info' ),
                    Html::el( 'span', [ 'class' => 'wedocs-fe-empty__text' ], $data['text']['empty'] )
                ),
            '' === $more ? null : Html::el(
                'div',
                [ 'class' => 'wedocs-fe-card__foot wedocs-doc-link' ],
                Html::el(
                    'a',
                    [
                        'class'       => Kit::button_class( 'secondary', 'wedocs-view-details-btn' ),
                        'href'        => $doc['url'],
                        'aria-label'  => "$more: {$doc['title']}",
                        'data-testid' => "wedocs-home-more-{$doc['id']}",
                    ] + $target,
                    $more
                )
            )
        );
    }

    /**
     * One section. Its articles fold in the browser, with or without a script.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $section Section.
     * @param array $data    See data().
     *
     * @return Html
     */
    private static function section( array $section, array $data ): Html {
        return Html::el(
            'li',
            [
                'class'       => 'wedocs-fe-section',
                'data-testid' => "wedocs-home-section-{$section['id']}",
            ],
            Html::el(
                'a',
                [
                    'class'       => 'wedocs-fe-section__link',
                    'href'        => $section['url'],
                    'data-testid' => "wedocs-home-section-link-{$section['id']}",
                ] + Kit::target( $data['newTab'] ),
                $section['title']
            ),
            $section['children'] ? Html::el(
                'details',
                [
                    'class'       => 'wedocs-fe-section__fold',
                    'open'        => $data['open'],
                    'data-testid' => "wedocs-home-articles-{$section['id']}",
                ],
                Html::el(
                    'summary',
                    [
                        'class'       => 'wedocs-fe-section__toggle',
                        'aria-label'  => str_replace( '%s', $section['title'], $data['text']['toggle'] ),
                        'data-testid' => "wedocs-home-section-toggle-{$section['id']}",
                    ],
                    Kit::icon( 'chevron' )
                ),
                self::articles( $section['children'], $data )
            ) : null
        );
    }

    /**
     * A list of articles with their own articles.
     *
     * @since WEDOCS_SINCE
     *
     * @param array[] $articles Articles.
     * @param array   $data     See data().
     *
     * @return Html
     */
    private static function articles( array $articles, array $data ): Html {
        return Html::el(
            'ul',
            [ 'class' => 'wedocs-fe-articles children' ],
            array_map(
                fn( $article ) => Html::el(
                    'li',
                    [ 'class' => 'wedocs-fe-articles__item' ],
                    Html::el(
                        'a',
                        [
                            'class'       => 'wedocs-fe-articles__link',
                            'href'        => $article['url'],
                            'data-testid' => "wedocs-home-article-{$article['id']}",
                        ] + Kit::target( $data['newTab'] ),
                        $article['title']
                    ),
                    $article['children'] ? self::articles( $article['children'], $data ) : null
                ),
                $articles
            )
        );
    }
}
