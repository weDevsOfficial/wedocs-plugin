<?php

namespace WeDevs\WeDocs\Frontend\Templates;

use WeDevs\WeDocs\Frontend\DocsHomePart;
use WeDevs\WeDocs\Frontend\Html;
use WeDevs\WeDocs\Frontend\Icons;
use WeDevs\WeDocs\Frontend\Kit;
use WeDevs\WeDocs\Frontend\Renderer;
use WeDevs\WeDocs\Services\DocsHome;

/**
 * Each doc as a heading with its sections as small tiles below it, for docs
 * that readers look through by topic. React's drawing is
 * src/frontend/parts/home/tiles.
 *
 * @since WEDOCS_SINCE
 */
class Tiles extends HomeTemplate {

    /**
     * {@inheritDoc}
     */
    public function id(): string {
        return 'tiles';
    }

    /**
     * {@inheritDoc}
     */
    public function label(): string {
        return __( 'Tiles', 'wedocs' );
    }

    /**
     * {@inheritDoc}
     */
    public function options(): array {
        return [ 'heading', 'columns', 'icons', 'text', 'count' ];
    }

    /**
     * {@inheritDoc}
     */
    public function heading(): string {
        return __( 'Browse the docs by topic', 'wedocs' );
    }

    /**
     * {@inheritDoc}
     */
    public function style(): string {
        return Renderer::template_style( 'wedocs-home-tiles', WEDOCS_PATH . '/assets/dist/', WEDOCS_ASSETS . '/dist/', 'home-tiles' );
    }

    /**
     * {@inheritDoc}
     *
     * A heading has an icon only when somebody chose one.
     */
    protected function fallback_icon(): array {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    public function data( array $data, array $docs, array $options, DocsHome $home ): array {
        $data            = parent::data( $data, $docs, $options, $home );
        $data['columns'] = (int) $options['columns'];
        $icons           = 'on' === $options['icons'] ? $home->section_icons( $docs ) : null;
        $folder          = Icons::shapes( 'folder' );

        foreach ( $data['docs'] as $place => $doc ) {
            foreach ( $doc['children'] as $index => $section ) {
                $articles = DocsHomePart::count( [ $section ] );
                $icon     = $icons[ $section['id'] ] ?? [];

                // The articles are not shown, so they stay out of the page.
                $doc['children'][ $index ] = [
                    'children' => [],
                    'icon'     => null === $icons ? [] : ( $icon ? $icon : $folder ),
                    /* translators: %s: number of articles. */
                    'count'    => $articles && 'on' === $options['count'] ? Html::plain( sprintf( _n( '%s article', '%s articles', $articles, 'wedocs' ), number_format_i18n( $articles ) ) ) : '',
                ] + $section;
            }

            // Each tile has a number of its own.
            $doc['count']           = '';
            $data['docs'][ $place ] = $doc;
        }

        return $data;
    }

    /**
     * {@inheritDoc}
     */
    public function html( array $data ): array {
        return array_values(
            array_filter(
                [
                    Html::el(
                        'div',
                        [ 'class' => 'wedocs-fe-tiles__top' ],
                        Html::el( 'h2', [ 'class' => 'wedocs-fe-tiles__heading' ], $data['heading'] ),
                        $data['search'] ? DocsHomePart::search( $data ) : null
                    ),
                    Html::el(
                        'ul',
                        [
                            'class'       => "wedocs-fe-tiles__list wedocs-fe-tiles__list--{$data['columns']} wedocs-docs-list",
                            'data-testid' => 'wedocs-home-list',
                        ],
                        array_map( static fn( $doc ) => self::doc( $doc, $data ), $data['docs'] )
                    ),
                    Kit::pagination( $data['pagination'], 'wedocs-home-pagination' ),
                ]
            )
        );
    }

    /**
     * One doc: its title and its sections.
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
                'class'       => 'wedocs-fe-tiles__doc wedocs-docs-single',
                'data-testid' => "wedocs-home-doc-{$doc['id']}",
            ],
            Html::el(
                'div',
                [ 'class' => 'wedocs-fe-tiles__head' ],
                Html::el(
                    'h3',
                    [ 'class' => 'wedocs-fe-tiles__title' ],
                    $doc['icon'] ? Kit::drawing( $doc['icon'] ) : null,
                    Html::el(
                        'a',
                        [
                            'class'       => 'wedocs-fe-tiles__open',
                            'href'        => $doc['url'],
                            'data-testid' => "wedocs-home-doc-link-{$doc['id']}",
                        ] + $target,
                        $doc['title']
                    )
                ),
                '' === $more ? null : Html::el(
                    'a',
                    [
                        'class'       => 'wedocs-fe-tiles__more',
                        'href'        => $doc['url'],
                        'aria-label'  => "$more: {$doc['title']}",
                        'data-testid' => "wedocs-home-more-{$doc['id']}",
                    ] + $target,
                    $more
                )
            ),
            '' === $doc['text'] ? null : Html::el( 'p', [ 'class' => 'wedocs-fe-tiles__text' ], $doc['text'] ),
            $doc['children']
                ? Html::el( 'ul', [ 'class' => 'wedocs-fe-tiles__sections' ], array_map( static fn( $section ) => self::tile( $section, $target ), $doc['children'] ) )
                : Html::el(
                    'p',
                    [
                        'class'       => 'wedocs-fe-empty',
                        'data-testid' => "wedocs-home-empty-{$doc['id']}",
                    ],
                    Kit::icon( 'info' ),
                    Html::el( 'span', [ 'class' => 'wedocs-fe-empty__text' ], $data['text']['empty'] )
                )
        );
    }

    /**
     * One section.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $section Section.
     * @param array $target  Attributes of a link that opens a new tab.
     *
     * @return Html
     */
    private static function tile( array $section, array $target ): Html {
        return Html::el(
            'li',
            [
                'class'       => 'wedocs-fe-tiles__section',
                'data-testid' => "wedocs-home-section-{$section['id']}",
            ],
            Html::el(
                'a',
                [
                    'class'       => 'wedocs-fe-tiles__tile',
                    'href'        => $section['url'],
                    'data-testid' => "wedocs-home-section-link-{$section['id']}",
                ] + $target,
                $section['icon'] ? Html::el( 'span', [ 'class' => 'wedocs-fe-tiles__icon' ], Kit::drawing( $section['icon'] ) ) : null,
                Html::el(
                    'span',
                    [ 'class' => 'wedocs-fe-tiles__about' ],
                    Html::el( 'span', [ 'class' => 'wedocs-fe-tiles__name' ], $section['title'] ),
                    '' === $section['count'] ? null : Html::el( 'span', [ 'class' => 'wedocs-fe-tiles__count' ], $section['count'] )
                )
            )
        );
    }
}
