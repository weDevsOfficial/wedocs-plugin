<?php

namespace WeDevs\WeDocs\Services;

use WeDevs\WeDocs\Frontend\Icons;
use WeDevs\WeDocs\Stores\DocListStore;

/**
 * What the docs home, `[wedocs]`, shows to the current reader.
 *
 * @since WEDOCS_SINCE
 */
class DocsHome {

    /**
     * Doc list store.
     *
     * @var DocListStore
     */
    private $store;

    /**
     * Doc access.
     *
     * @var DocAccess
     */
    private $access;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param DocListStore $store  Doc list store.
     * @param DocAccess    $access Doc access.
     */
    public function __construct( DocListStore $store, DocAccess $access ) {
        $this->store  = $store;
        $this->access = $access;
    }

    /**
     * Get one page of docs with their sections.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $args {
     *     Attributes of the shortcode.
     *
     *     @type string     $include  IDs of the docs to show, `any` for all.
     *     @type string     $exclude  IDs of the docs to leave out.
     *     @type int|string $items    Sections of a doc.
     *     @type int|string $paginate Docs on a page, '' for all of them.
     * }
     * @param int   $page Page asked for, from 1.
     *
     * @return array{docs: array[], page: int, pages: int} Each doc is `[ 'doc' => WP_Post, 'sections' => WP_Post[] ]`.
     */
    public function page( array $args, int $page ): array {
        $parent_args = [
            'parent'      => 0,
            'post_type'   => 'docs',
            'sort_column' => 'menu_order',
        ];

        if ( 'any' !== $args['include'] ) {
            $parent_args['include'] = $args['include'];
        }

        if ( ! empty( $args['exclude'] ) ) {
            $parent_args['exclude'] = $args['exclude'];
        }

        // `include` can name a section too, and the doc above that one may be hidden from the reader.
        $docs = $this->readable( $this->store->docs( apply_filters( 'wedocs_shortcode_page_parent_args', $parent_args ) ) );

        $per_page = absint( $args['paginate'] );
        $pages    = $per_page ? max( 1, (int) ceil( count( $docs ) / $per_page ) ) : 1;
        $page     = min( max( 1, $page ), $pages );

        if ( $pages > 1 ) {
            $docs = array_slice( $docs, ( $page - 1 ) * $per_page, $per_page );
        }

        $sections = $this->sections( $docs, (int) $args['items'] );
        $list     = [];

        foreach ( $docs as $doc ) {
            $list[] = [
                'doc'      => $doc,
                'sections' => $this->readable( $sections[ $doc->ID ] ?? [] ),
            ];
        }

        return [
            'docs'  => $list,
            'page'  => $page,
            'pages' => $pages,
        ];
    }

    /**
     * Get the sections of each doc.
     *
     * With one query for all docs. Only a doc whose arguments a filter has
     * changed gets a query of its own.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_Post[] $docs  Docs.
     * @param int        $limit Most sections of a doc, -1 for all.
     *
     * @return array<int, \WP_Post[]> By the ID of the doc.
     */
    private function sections( array $docs, int $limit ): array {
        $sections = [];
        $together = [];
        $shared   = [
            'post_type'   => 'docs',
            'post_status' => 'publish',
            'orderby'     => 'menu_order',
            'order'       => 'ASC',
        ];

        foreach ( $docs as $doc ) {
            $args     = [ 'post_parent' => $doc->ID ] + $shared + [ 'numberposts' => $limit ];
            $filtered = apply_filters( 'wedocs_shortcode_page_section_args', $args );

            // WordPress reads 0 and numbers below -1 in its own way.
            if ( $filtered === $args && ( $limit > 0 || -1 === $limit ) ) {
                $together[] = $doc->ID;
            } else {
                $sections[ $doc->ID ] = $this->store->sections( $filtered );
            }
        }

        if ( $together ) {
            $found = $this->store->by_parent(
                $shared + [
                    'post_parent__in' => $together,
                    'posts_per_page'  => -1,
                ]
            );

            $sections += array_map( static fn( $posts ) => array_slice( $posts, 0, $limit > 0 ? $limit : null ), $found );
        }

        return $sections;
    }

    /**
     * Get the articles below the sections that are shown, as far as the reader
     * may see them, by the ID of the doc above them.
     *
     * One query for each level, whatever the number of sections.
     *
     * @since WEDOCS_SINCE
     *
     * @param array[] $docs See page().
     *
     * @return array<int, \WP_Post[]>
     */
    public function articles( array $docs ): array {
        $args = [
            'post_type'      => 'docs',
            'posts_per_page' => '-1',
            'orderby'        => 'menu_order',
            'order'          => 'ASC',
        ];

        // The same filter with the same arguments as for the sections of a doc, as in templates/shortcode.php.
        $args     = apply_filters( 'wedocs_shortcode_page_section_args', $args );
        $parents  = array_merge( [], ...array_map( static fn( $entry ) => wp_list_pluck( array_values( $entry['sections'] ), 'ID' ), array_values( $docs ) ) );
        $articles = [];

        while ( $parents ) {
            $level = array_map( [ $this, 'readable' ], $this->store->by_parent( [ 'post_parent__in' => $parents ] + $args ) );
            // Docs in a circle would never end.
            $level     = array_diff_key( $level, $articles );
            $articles += $level;
            $parents   = $level ? wp_list_pluck( array_merge( ...array_values( $level ) ), 'ID' ) : [];
        }

        return $articles;
    }

    /**
     * Get the icon of a doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_Post $doc Doc.
     *
     * @return array[] See Icons::shapes(), none when it has no icon.
     */
    public function icon( \WP_Post $doc ): array {
        return Icons::shapes( $this->store->icon( $doc->ID ) );
    }

    /**
     * Get the icons of the sections of these docs.
     *
     * @since WEDOCS_SINCE
     *
     * @param array[] $docs See page().
     *
     * @return array<int, array[]> See icon(), by the ID of the section.
     */
    public function section_icons( array $docs ): array {
        $sections = array_merge( [], ...array_map( 'array_values', array_column( $docs, 'sections' ) ) );
        $this->store->load_icons( $sections );

        return array_combine( wp_list_pluck( $sections, 'ID' ), array_map( [ $this, 'icon' ], $sections ) );
    }

    /**
     * Get what a doc is about in a few words: its excerpt, else the start of its text.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_Post $doc Doc the reader may read.
     *
     * @return string Plain text, '' for a doc with a password or without a text.
     */
    public function summary( \WP_Post $doc ): string {
        if ( '' !== $doc->post_password ) {
            return '';
        }

        // Not get_the_excerpt(): it runs the blocks and shortcodes of every doc of the list.
        $text = $doc->post_excerpt;

        if ( '' === trim( $text ) ) {
            // A heading says little without its text, and two paragraphs are not one word.
            $text = (string) preg_replace(
                [ '#<(h[1-6])\b.*?</\1>#is', '#</(?:p|li|div|dt|dd|td|th|blockquote|figcaption)>|<br\b[^>]*>#i' ],
                [ ' ', '$0 ' ],
                strip_shortcodes( excerpt_remove_blocks( $doc->post_content ) )
            );
        }

        return wp_trim_words( $text, 16, '…' );
    }

    /**
     * Get the articles with the most views the current reader may read.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $limit Most articles.
     *
     * @return \WP_Post[]
     */
    public function popular( int $limit ): array {
        // Some more, because the reader may not be allowed to read each.
        return array_slice( array_values( $this->readable( $this->store->most_viewed( $limit * 5 ) ) ), 0, $limit );
    }

    /**
     * Get the articles that were changed last, as far as the current reader may read them.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $limit Most articles.
     *
     * @return \WP_Post[]
     */
    public function recent( int $limit ): array {
        return array_slice( array_values( $this->readable( $this->store->last_changed( $limit * 5 ) ) ), 0, $limit );
    }

    /**
     * Get the docs that are open to every reader.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $args Arguments of WP_Query: how many, and which to leave out.
     *
     * @return array<int, \WP_Post[]> In their order, by the ID of the one above them.
     */
    public function open_docs( array $args ): array {
        return $this->store->open_docs( $args );
    }

    /**
     * Leave out the docs the current reader may not read.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_Post[] $docs Docs.
     *
     * @return \WP_Post[]
     */
    private function readable( array $docs ): array {
        return array_filter( $docs, fn( $doc ) => $this->access->can_read( $doc->ID ) );
    }
}
