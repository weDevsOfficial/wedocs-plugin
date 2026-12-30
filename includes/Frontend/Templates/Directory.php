<?php

namespace WeDevs\WeDocs\Frontend\Templates;

use WeDevs\WeDocs\Frontend\DocsHomePart;
use WeDevs\WeDocs\Frontend\Html;
use WeDevs\WeDocs\Frontend\Kit;
use WeDevs\WeDocs\Frontend\Renderer;
use WeDevs\WeDocs\Services\DocsHome;

/**
 * The docs from A to Z in a few narrow columns, for a site with many of them.
 * React's drawing is src/frontend/parts/home/directory.
 *
 * @since WEDOCS_SINCE
 */
class Directory extends HomeTemplate {

    /**
     * {@inheritDoc}
     */
    public function id(): string {
        return 'directory';
    }

    /**
     * {@inheritDoc}
     */
    public function label(): string {
        return __( 'Directory', 'wedocs' );
    }

    /**
     * {@inheritDoc}
     */
    public function options(): array {
        return [ 'heading', 'columns', 'icons', 'count' ];
    }

    /**
     * {@inheritDoc}
     */
    public function heading(): string {
        return __( 'All docs from A to Z', 'wedocs' );
    }

    /**
     * {@inheritDoc}
     */
    public function style(): string {
        return Renderer::template_style( 'wedocs-home-directory', WEDOCS_PATH . '/assets/dist/', WEDOCS_ASSETS . '/dist/', 'home-directory' );
    }

    /**
     * {@inheritDoc}
     */
    public function data( array $data, array $docs, array $options, DocsHome $home ): array {
        $data   = parent::data( $data, $docs, $options, $home );
        $groups = [];

        foreach ( $data['docs'] as $doc ) {
            // Quotes and the like are not what somebody looks a title up by, and É is an E.
            $name = (string) preg_replace( '/^[^\p{L}\p{N}]+/u', '', remove_accents( $doc['title'] ) );

            // What it does not show stays out of the page.
            $groups[ self::letter( $name ) ][] = [
                'name' => $name,
                'doc'  => [ 'children' => [] ] + $doc,
            ];
        }

        // # sorts before every letter.
        ksort( $groups, SORT_STRING );

        $data['columns'] = (int) $options['columns'];
        $data['label']   = Html::plain( __( 'Letters', 'wedocs' ) );
        $data['groups']  = [];
        $data['docs']    = [];

        foreach ( $groups as $letter => $group ) {
            usort( $group, static fn( $one, $other ) => strnatcasecmp( $one['name'], $other['name'] ) );

            $data['groups'][] = [
                'letter' => $letter,
                'size'   => count( $group ),
            ];

            array_push( $data['docs'], ...array_column( $group, 'doc' ) );
        }

        return $data;
    }

    /**
     * Get the letter a title stands under.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $name Title without accents and signs in front.
     *
     * @return string A capital, or # for a digit or nothing.
     */
    private static function letter( string $name ): string {
        $first = mb_strtoupper( mb_substr( $name, 0, 1 ) );

        return preg_match( '/^\p{L}/u', $first ) ? $first : '#';
    }

    /**
     * {@inheritDoc}
     */
    public function html( array $data ): array {
        $letters = [];
        $groups  = [];
        $start   = 0;

        foreach ( $data['groups'] as $group ) {
            $docs = array_slice( $data['docs'], $start, $group['size'] );
            $id   = "wedocs-letter-{$docs[0]['id']}";

            $letters[] = Html::el(
                'a',
                [
                    'class' => 'wedocs-fe-directory__jump',
                    'href'  => "#$id",
                ],
                $group['letter']
            );
            $groups[]  = Html::el(
                'li',
                [
                    'class' => 'wedocs-fe-directory__group',
                    'id'    => $id,
                ],
                Html::el( 'h3', [ 'class' => 'wedocs-fe-directory__letter' ], $group['letter'] ),
                Html::el( 'ul', [ 'class' => 'wedocs-fe-directory__docs' ], array_map( static fn( $doc ) => self::doc( $doc, $data ), $docs ) )
            );
            $start    += $group['size'];
        }

        return array_values(
            array_filter(
                [
                    Html::el(
                        'div',
                        [ 'class' => 'wedocs-fe-directory__top' ],
                        Html::el( 'h2', [ 'class' => 'wedocs-fe-directory__heading' ], $data['heading'] ),
                        $data['search'] ? DocsHomePart::search( $data ) : null
                    ),
                    count( $letters ) > 1 ? Html::el(
                        'nav',
                        [
                            'class'       => 'wedocs-fe-directory__bar',
                            'aria-label'  => $data['label'],
                            'data-testid' => 'wedocs-home-letters',
                        ],
                        $letters
                    ) : null,
                    Html::el(
                        'ul',
                        [
                            'class'       => "wedocs-fe-directory__list wedocs-fe-directory__list--{$data['columns']} wedocs-docs-list",
                            'data-testid' => 'wedocs-home-list',
                        ],
                        $groups
                    ),
                    Kit::pagination( $data['pagination'], 'wedocs-home-pagination' ),
                ]
            )
        );
    }

    /**
     * One doc as a line.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $doc  Doc.
     * @param array $data See data().
     *
     * @return Html
     */
    private static function doc( array $doc, array $data ): Html {
        return Html::el(
            'li',
            [
                'class'       => 'wedocs-fe-directory__doc wedocs-docs-single',
                'data-testid' => "wedocs-home-doc-{$doc['id']}",
            ],
            Html::el(
                'a',
                [
                    'class'       => 'wedocs-fe-directory__link',
                    'href'        => $doc['url'],
                    'data-testid' => "wedocs-home-doc-link-{$doc['id']}",
                ] + Kit::target( $data['newTab'] ),
                $doc['icon'] ? Kit::drawing( $doc['icon'] ) : null,
                Html::el( 'span', [ 'class' => 'wedocs-fe-directory__title' ], $doc['title'] ),
                '' === $doc['count'] ? null : Html::el( 'span', [ 'class' => 'wedocs-fe-directory__count' ], $doc['count'] )
            )
        );
    }
}
