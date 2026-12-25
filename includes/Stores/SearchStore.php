<?php

namespace WeDevs\WeDocs\Stores;

use WeDevs\WeDocs\Models\Doc;

/**
 * The queries behind every search of docs.
 *
 * It asks no permission: the services leave out what the caller may not see.
 *
 * Docs of Dokan vendors are left out by WeDevs\WeDocs\Frontend, on
 * `pre_get_posts`. That class does not run in admin-ajax.php, so an ajax action
 * that uses matches() or roots() shows them, a known gap that is kept:
 * docs/audit/2026-12-25-gaps-found-by-regression-tests.md, 1 and 2.
 *
 * @since WEDOCS_SINCE
 */
class SearchStore {

    /**
     * Find docs by words in their title, excerpt or content.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $text Words, '' for every doc.
     * @param array  $args WP_Query args: which docs, `posts_per_page`, and `paged` or `no_found_rows`.
     *
     * @return array{ids: int[], total: int} The page, and how many there are on all pages.
     */
    public function matches( string $text, array $args ): array {
        // WP_Query strips slashes from the words it is given.
        return $this->page( [ 's' => wp_slash( $text ) ] + $args );
    }

    /**
     * Get one page of the published docs at the top of the tree.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $args WP_Query args: `posts_per_page`, `paged`, the order and the docs to leave out.
     *
     * @return array{ids: int[], total: int} The page, and how many there are on all pages.
     */
    public function roots( array $args ): array {
        return $this->page(
            [
                'post_status' => 'publish',
                'post_parent' => 0,
            ] + $args
        );
    }

    /**
     * Get every doc of some statuses, in the order of the sidebar.
     *
     * @since WEDOCS_SINCE
     *
     * @param string[] $statuses Post statuses.
     * @param bool     $vendor   Whether to get the docs of Dokan vendors, or the others.
     *
     * @return int[] Post IDs.
     */
    public function all( array $statuses, bool $vendor = false ): array {
        $vendor_docs = [
            [
                'key'   => DocStore::VENDOR_META,
                'value' => '1',
            ],
        ];

        $posts = get_posts(
            [
                'post_type'                  => Doc::POST_TYPE,
                'post_status'                => $statuses,
                'posts_per_page'             => -1,
                'orderby'                    => 'menu_order',
                'order'                      => 'ASC',
                'meta_query'                 => $vendor ? $vendor_docs : wedocs_exclude_vendor_doc_meta_query(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
                'update_post_term_cache'     => false,
                // Frontend leaves vendor docs out of a query that does not say so.
                'wedocs_include_vendor_docs' => $vendor,
            ]
        );

        $ids = wp_list_pluck( $posts, 'ID' );

        $this->load_ancestors( $ids );

        return $ids;
    }

    /**
     * Run a query for docs.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $args WP_Query args.
     *
     * @return array{ids: int[], total: int}
     */
    private function page( array $args ): array {
        $args += [
            'post_type'              => Doc::POST_TYPE,
            'update_post_term_cache' => false,
        ];

        $query = new \WP_Query( $args );
        $total = $query->found_posts;

        // WP_Query counts nothing when the page is past the last one.
        if ( ! $query->posts && ( $args['paged'] ?? 1 ) > 1 ) {
            $total = ( new \WP_Query( [ 'paged' => 1 ] + $args ) )->found_posts;
        }

        $ids = wp_list_pluck( $query->posts, 'ID' );

        $this->load_ancestors( $ids );

        return [
            'ids'   => $ids,
            'total' => (int) $total,
        ];
    }

    /**
     * Load the docs above some docs, a level at a time: a permalink holds the
     * slug of each, and would run a query for every one.
     *
     * @since WEDOCS_SINCE
     *
     * @param int[] $ids Post IDs of docs that are loaded.
     *
     * @return void
     */
    public function load_ancestors( array $ids ): void {
        $level = $ids;

        while ( true ) {
            // The difference ends the walk when two docs are each other's parent.
            $level = array_diff( array_unique( array_filter( array_map( 'wp_get_post_parent_id', $level ) ) ), $ids );

            if ( ! $level ) {
                return;
            }

            _prime_post_caches( $level, false, false );

            $ids = array_merge( $ids, $level );
        }
    }
}
