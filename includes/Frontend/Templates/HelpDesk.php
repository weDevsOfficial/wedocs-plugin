<?php

namespace WeDevs\WeDocs\Frontend\Templates;

use WeDevs\WeDocs\Frontend\DocsHomePart;
use WeDevs\WeDocs\Frontend\Html;
use WeDevs\WeDocs\Frontend\Kit;
use WeDevs\WeDocs\Frontend\Renderer;

/**
 * A band with the search and the most-read articles, and the docs as topics
 * below it. React's drawing is src/frontend/parts/home/help-desk.
 *
 * @since WEDOCS_SINCE
 */
class HelpDesk extends HomeTemplate {

    /**
     * {@inheritDoc}
     */
    public function id(): string {
        return 'help-desk';
    }

    /**
     * {@inheritDoc}
     */
    public function label(): string {
        return __( 'Help desk', 'wedocs' );
    }

    /**
     * {@inheritDoc}
     */
    public function options(): array {
        return [ 'heading', 'popular', 'pattern', 'columns', 'icons', 'text', 'count' ];
    }

    /**
     * {@inheritDoc}
     */
    public function heading(): string {
        return __( 'What do you need help with?', 'wedocs' );
    }

    /**
     * {@inheritDoc}
     */
    public function style(): string {
        return Renderer::template_style( 'wedocs-home-help-desk', WEDOCS_PATH . '/assets/dist/', WEDOCS_ASSETS . '/dist/', 'home-help-desk' );
    }

    /**
     * {@inheritDoc}
     */
    public function data( array $data, array $docs, array $options, \WeDevs\WeDocs\Services\DocsHome $home ): array {
        $data            = parent::data( $data, $docs, $options, $home );
        $data['columns'] = (int) $options['columns'];
        // The icons of the docs, repeated until they fill the band.
        $icons           = array_column( $data['docs'], 'icon' );
        $data['pattern'] = 'on' === $options['pattern'] && array_filter( $icons )
            ? array_map( static fn( $index ) => $index % count( $icons ), range( 0, 39 ) )
            : [];

        // What a topic does not show stays out of the page.
        foreach ( $data['docs'] as $index => $doc ) {
            $data['docs'][ $index ]['children'] = [];
        }

        return $data;
    }

    /**
     * {@inheritDoc}
     */
    public function html( array $data ): array {
        $popular = $data['popular']['docs'];

        return array_values(
            array_filter(
                [
                    Html::el(
                        'div',
                        [
                            'class'       => 'wedocs-fe-desk__band',
                            'data-testid' => 'wedocs-home-band',
                        ],
                        $data['pattern'] ? Html::el(
                            'div',
                            [
                                'class'       => 'wedocs-fe-desk__pattern',
                                'aria-hidden' => 'true',
                            ],
                            array_map( static fn( $index ) => Kit::drawing( $data['docs'][ $index ]['icon'] ), $data['pattern'] )
                        ) : null,
                        '' === $data['heading'] ? null : Html::el( 'h2', [ 'class' => 'wedocs-fe-desk__heading' ], $data['heading'] ),
                        $data['search'] ? DocsHomePart::search( $data ) : null,
                        $popular ? Html::el(
                            'div',
                            [
                                'class'       => 'wedocs-fe-desk__popular',
                                'data-testid' => 'wedocs-home-popular',
                            ],
                            Html::el( 'span', [ 'class' => 'wedocs-fe-desk__label' ], $data['popular']['label'] ),
                            Html::el(
                                'ul',
                                [ 'class' => 'wedocs-fe-desk__links' ],
                                array_map(
                                    static fn( $doc ) => Html::el(
                                        'li',
                                        [ 'class' => 'wedocs-fe-desk__item' ],
                                        Html::el(
                                            'a',
                                            [
                                                'class'       => 'wedocs-fe-desk__link',
                                                'href'        => $doc['url'],
                                                'data-testid' => "wedocs-home-popular-{$doc['id']}",
                                            ] + Kit::target( $data['newTab'] ),
                                            $doc['title']
                                        )
                                    ),
                                    $popular
                                )
                            )
                        ) : null
                    ),
                    Html::el(
                        'ul',
                        [
                            'class'       => "wedocs-fe-desk__topics wedocs-fe-desk__topics--{$data['columns']} wedocs-docs-list",
                            'data-testid' => 'wedocs-home-list',
                        ],
                        array_map( static fn( $doc ) => self::topic( $doc, $data ), $data['docs'] )
                    ),
                    Kit::pagination( $data['pagination'], 'wedocs-home-pagination' ),
                ]
            )
        );
    }

    /**
     * One doc as a topic. The link covers all of it.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $doc  Doc.
     * @param array $data See data().
     *
     * @return Html
     */
    private static function topic( array $doc, array $data ): Html {
        return Html::el(
            'li',
            [
                'class'       => 'wedocs-fe-desk__topic wedocs-docs-single',
                'data-testid' => "wedocs-home-doc-{$doc['id']}",
            ],
            $doc['icon'] ? Html::el( 'span', [ 'class' => 'wedocs-fe-desk__icon' ], Kit::drawing( $doc['icon'] ) ) : null,
            Html::el(
                'div',
                [ 'class' => 'wedocs-fe-desk__about' ],
                Html::el(
                    'h3',
                    [ 'class' => 'wedocs-fe-desk__title' ],
                    Html::el(
                        'a',
                        [
                            'class'       => 'wedocs-fe-desk__open',
                            'href'        => $doc['url'],
                            'data-testid' => "wedocs-home-doc-link-{$doc['id']}",
                        ] + Kit::target( $data['newTab'] ),
                        $doc['title']
                    )
                ),
                '' === $doc['text'] ? null : Html::el( 'p', [ 'class' => 'wedocs-fe-desk__text' ], $doc['text'] ),
                '' === $doc['count'] ? null : Html::el( 'p', [ 'class' => 'wedocs-fe-desk__count' ], $doc['count'] )
            )
        );
    }
}
