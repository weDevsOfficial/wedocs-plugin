<?php

namespace WeDevs\WeDocs\Frontend\Templates;

use WeDevs\WeDocs\Frontend\DocsHomePart;
use WeDevs\WeDocs\Frontend\Html;
use WeDevs\WeDocs\Frontend\Icons;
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
     * Most articles in a group of cards.
     *
     * @var int
     */
    const CARDS = 10;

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
        return [ 'heading', 'popular', 'pattern', 'trending', 'recent', 'products', 'dark_topics', 'categories', 'columns', 'icons', 'text', 'count' ];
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
        $trending = 'on' === $options['trending'];

        // The cards stand in for the links.
        $data            = parent::data( $data, $docs, ( $trending ? [ 'popular' => 'off' ] : [] ) + $options, $home );
        $data['columns'] = (int) $options['columns'];
        $data['dark']    = 'on' === $options['dark_topics'];
        $groups          = [
            $this->group( 'trending', __( 'Trending articles', 'wedocs' ), $trending ? $this->cards( $home->popular( self::CARDS, $options ), $options, $home ) : [] ),
            $this->group( 'recent', __( 'Recently updated', 'wedocs' ), 'on' === $options['recent'] ? $this->cards( $home->recent( self::CARDS, $options ), $options, $home ) : [] ),
        ];

        $data['groups']     = array_values( array_filter( $groups ) );
        $data['categories'] = $this->group( 'categories', __( 'Browse by category', 'wedocs' ), 'on' === $options['categories'] ? $this->sections( $data['docs'], $docs, $options, $home ) : [] );
        $data['products']   = 'on' === $options['products'];
        // On its own the list needs no name.
        $data['productsLabel'] = $data['groups'] || $data['categories'] ? Html::plain( __( 'Browse by product', 'wedocs' ) ) : '';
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
     * Cards under a name.
     *
     * @since WEDOCS_SINCE
     *
     * @param string  $id    Name for the test ids.
     * @param string  $label Name for the reader.
     * @param array[] $cards Cards.
     *
     * @return array{id: string, label: string, cards: array[]}|null Null without a card.
     */
    private function group( string $id, string $label, array $cards ): ?array {
        return $cards ? [
            'id'    => $id,
            'label' => Html::plain( $label ),
            'cards' => $cards,
        ] : null;
    }

    /**
     * Get articles as cards.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_Post[]                         $articles Articles the reader may read.
     * @param array                              $options  See data().
     * @param \WeDevs\WeDocs\Services\DocsHome $home     Docs home.
     *
     * @return array[]
     */
    private function cards( array $articles, array $options, \WeDevs\WeDocs\Services\DocsHome $home ): array {
        return array_map(
            function ( $doc ) use ( $options, $home ) {
                $icon = $home->icon( $doc );

                return self::article( $doc ) + [
                    'icon' => 'on' === $options['icons'] ? ( $icon ? $icon : $this->fallback_icon() ) : [],
                    'note' => '',
                ];
            },
            $articles
        );
    }

    /**
     * Get the sections of the docs as cards, with the name of their doc where there are several.
     *
     * @since WEDOCS_SINCE
     *
     * @param array[]                            $entries The docs of data().
     * @param array[]                            $docs    See DocsHome::page().
     * @param array                              $options See data().
     * @param \WeDevs\WeDocs\Services\DocsHome $home    Docs home.
     *
     * @return array[]
     */
    private function sections( array $entries, array $docs, array $options, \WeDevs\WeDocs\Services\DocsHome $home ): array {
        $icons  = 'on' === $options['icons'] ? $home->section_icons( $docs ) : null;
        $folder = Icons::shapes( 'folder' );
        $cards  = [];

        foreach ( $entries as $doc ) {
            foreach ( $doc['children'] as $section ) {
                $icon    = $icons[ $section['id'] ] ?? [];
                $cards[] = [
                    'id'    => $section['id'],
                    'title' => $section['title'],
                    'url'   => $section['url'],
                    'icon'  => null === $icons ? [] : ( $icon ? $icon : $folder ),
                    'note'  => count( $entries ) > 1 ? $doc['title'] : '',
                ];
            }
        }

        return $cards;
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
                    ...array_map( static fn( $group ) => self::block( $group, $data ), $data['groups'] ),
                    $data['products'] && $data['productsLabel'] ? Html::el( 'h3', [ 'class' => 'wedocs-fe-desk__subheading' ], $data['productsLabel'] ) : null,
                    $data['products'] ? Html::el(
                        'ul',
                        [
                            'class'       => "wedocs-fe-desk__topics wedocs-fe-desk__topics--{$data['columns']} " . ( $data['dark'] ? 'wedocs-fe-desk__topics--dark ' : '' ) . 'wedocs-docs-list',
                            'data-testid' => 'wedocs-home-list',
                        ],
                        array_map( static fn( $doc ) => self::topic( $doc, $data ), $data['docs'] )
                    ) : null,
                    $data['categories'] ? self::block( $data['categories'], $data ) : null,
                    $data['products'] || $data['categories'] ? Kit::pagination( $data['pagination'], 'wedocs-home-pagination' ) : null,
                ]
            )
        );
    }

    /**
     * A group of cards under its name.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $group See group().
     * @param array $data  See data().
     *
     * @return Html
     */
    private static function block( array $group, array $data ): Html {
        return Html::el(
            'section',
            [
                'class'       => 'wedocs-fe-desk__group',
                'data-testid' => "wedocs-home-{$group['id']}",
            ],
            Html::el( 'h3', [ 'class' => 'wedocs-fe-desk__subheading' ], $group['label'] ),
            Html::el(
                'ul',
                [ 'class' => 'wedocs-fe-desk__cards' ],
                array_map(
                    static fn( $card ) => Html::el(
                        'li',
                        [],
                        Html::el(
                            'a',
                            [
                                'class'       => 'wedocs-fe-desk__card',
                                'href'        => $card['url'],
                                'data-testid' => "wedocs-home-{$group['id']}-{$card['id']}",
                            ] + Kit::target( $data['newTab'] ),
                            $card['icon'] ? Kit::drawing( $card['icon'] ) : null,
                            Html::el( 'span', [], $card['title'] ),
                            '' === $card['note'] ? null : Html::el( 'span', [ 'class' => 'wedocs-fe-desk__note' ], $card['note'] )
                        )
                    ),
                    $group['cards']
                )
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
