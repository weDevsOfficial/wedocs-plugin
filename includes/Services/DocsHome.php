<?php

namespace WeDevs\WeDocs\Services;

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

        $list = [];

        foreach ( $docs as $doc ) {
            $section_args = [
                'post_parent' => $doc->ID,
                'post_type'   => 'docs',
                'post_status' => 'publish',
                'orderby'     => 'menu_order',
                'order'       => 'ASC',
                'numberposts' => (int) $args['items'],
            ];

            $list[] = [
                'doc'      => $doc,
                'sections' => $this->readable( $this->store->sections( apply_filters( 'wedocs_shortcode_page_section_args', $section_args ) ) ),
            ];
        }

        return [
            'docs'  => $list,
            'page'  => $page,
            'pages' => $pages,
        ];
    }

    /**
     * Get every article the reader may see, by the ID of the doc above it.
     *
     * @since WEDOCS_SINCE
     *
     * @return array<int, \WP_Post[]>
     */
    public function articles(): array {
        $args = [
            'post_type'      => 'docs',
            'posts_per_page' => '-1',
            'orderby'        => 'menu_order',
            'order'          => 'ASC',
        ];

        // The same filter with the same arguments as for the sections of a doc, as in templates/shortcode.php.
        return array_map( [ $this, 'readable' ], $this->store->by_parent( apply_filters( 'wedocs_shortcode_page_section_args', $args ) ) );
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
