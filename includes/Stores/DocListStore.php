<?php

namespace WeDevs\WeDocs\Stores;

/**
 * The queries behind the docs home.
 *
 * Site owners change them with filters, so each takes the arguments of
 * WordPress as they are and answers with posts. It asks no permission: the
 * service leaves out what the reader may not see.
 *
 * @since WEDOCS_SINCE
 */
class DocListStore {

    /**
     * Arguments of a query whose docs are only shown as links.
     *
     * @var array<string, bool>
     */
    const TITLES_ONLY = [
        'no_found_rows'          => true,
        'update_post_meta_cache' => false,
        'update_post_term_cache' => false,
    ];

    /**
     * Get the docs of a list, without those of Dokan vendors: they are for the
     * vendor dashboard.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $args Arguments of get_pages().
     *
     * @return \WP_Post[]
     */
    public function docs( array $args ): array {
        $docs = get_pages( $args );
        $docs = is_array( $docs ) ? $docs : [];

        // get_pages() leaves the meta out, and the flag would be a query for each doc.
        update_meta_cache( 'post', wp_list_pluck( $docs, 'ID' ) );

        return array_filter( $docs, fn( $doc ) => ! DocStore::is_for_vendors( $doc->ID ) );
    }

    /**
     * Get the published articles and sections with the most views, without
     * those of Dokan vendors.
     *
     * @since WEDOCS_SINCE
     *
     * @param int   $limit Most of them.
     * @param array $args  More arguments of WP_Query: which docs to look in.
     *
     * @return \WP_Post[]
     */
    public function most_viewed( int $limit, array $args = [] ): array {
        return $this->open_articles(
            $limit,
            $args + [
                'meta_key' => AnalyticsStore::VIEWS_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- only docs that were viewed have it.
                'orderby'  => [
                    'meta_value_num' => 'DESC',
                    'ID'             => 'ASC',
                ],
            ]
        );
    }

    /**
     * Get the articles that were changed last.
     *
     * @since WEDOCS_SINCE
     *
     * @param int   $limit Most articles.
     * @param array $args  More arguments of WP_Query: which docs to look in.
     *
     * @return \WP_Post[]
     */
    public function last_changed( int $limit, array $args = [] ): array {
        return $this->open_articles(
            $limit,
            $args + [
                'orderby' => [
                    'modified' => 'DESC',
                    'ID'       => 'DESC',
                ],
            ]
        );
    }

    /**
     * Get published articles without a password that are not for vendors.
     *
     * @since WEDOCS_SINCE
     *
     * @param int   $limit Most articles.
     * @param array $args  More arguments of WP_Query: their order, and which docs to look in.
     *
     * @return \WP_Post[]
     */
    private function open_articles( int $limit, array $args ): array {
        $docs = ( new \WP_Query() )->query(
            $args + [
                'post_type'              => 'docs',
                'post_status'            => 'publish',
                'post_parent__not_in'    => [ 0 ],
                'has_password'           => false,
                'posts_per_page'         => $limit,
                'no_found_rows'          => true,
                'update_post_term_cache' => false,
            ]
        );

        // The flag of vendors, the rules of weDocs Pro and the permalink all ask for the docs above.
        DocStore::load_ancestors( wp_list_pluck( $docs, 'ID' ), true );

        return array_filter( $docs, static fn( $doc ) => ! DocStore::is_for_vendors( $doc->ID ) );
    }

    /**
     * Get the ID of an article to show a template with: the longest of the first ones without a password.
     *
     * @since WEDOCS_SINCE
     *
     * @return int 0 for none.
     */
    public function sample_article(): int {
        $longest  = 0;
        $length   = -1;
        $query    = new \WP_Query();
        $tops     = $query->query(
            [
                'post_type'      => 'docs',
                'post_status'    => 'any',
                'post_parent'    => 0,
                'posts_per_page' => -1,
                'fields'         => 'ids',
            ] + self::TITLES_ONLY
        );
        $articles = $query->query(
            [
                'post_type'           => 'docs',
                'post_status'         => 'publish',
                'posts_per_page'      => 20,
                // What is right below a doc is a section. A site can have more of them than fit in one query.
                'post_parent__not_in' => array_merge( [ 0 ], $tops ),
                'has_password'        => false,
                'orderby'             => 'ID',
                'order'               => 'ASC',
            ] + self::TITLES_ONLY
        );

        foreach ( $articles as $doc ) {
            if ( strlen( $doc->post_content ) > $length ) {
                $longest = $doc->ID;
                $length  = strlen( $doc->post_content );
            }
        }

        return $longest;
    }

    /**
     * Get the published docs below one, at any depth, and only those that are
     * below no unpublished one.
     *
     * The same query as wp_list_pages(), so filters on get_pages() still count.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Post ID.
     *
     * @return array<int, \WP_Post[]> In their order, by the ID of the one above them.
     */
    public function below( int $id ): array {
        $children = [];
        $docs     = get_pages(
            [
                'child_of'    => $id,
                'post_type'   => 'docs',
                'sort_column' => 'menu_order, post_title',
            ]
        );

        foreach ( is_array( $docs ) ? $docs : [] as $doc ) {
            $children[ (int) $doc->post_parent ][] = $doc;
        }

        $this->load_icons( $children[ $id ] ?? [] );

        return $children;
    }

    /**
     * Get the published docs without a password, and without those of Dokan vendors.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $args More arguments of WP_Query.
     *
     * @return array<int, \WP_Post[]> In their order, by the ID of the one above them.
     */
    public function open_docs( array $args ): array {
        $children = [];
        $docs     = ( new \WP_Query() )->query(
            $args + [
                'post_type'              => 'docs',
                'post_status'            => 'publish',
                'has_password'           => false,
                'orderby'                => [
                    'menu_order' => 'ASC',
                    'title'      => 'ASC',
                ],
                'no_found_rows'          => true,
                'update_post_term_cache' => false,
            ]
        );

        foreach ( $docs as $doc ) {
            if ( ! DocStore::is_for_vendors( $doc->ID ) ) {
                $children[ (int) $doc->post_parent ][] = $doc;
            }
        }

        return $children;
    }

    /**
     * Get the icons of many docs ready with one query, for icon().
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_Post[] $docs Docs.
     *
     * @return void
     */
    public function load_icons( array $docs ): void {
        update_meta_cache( 'post', wp_list_pluck( $docs, 'ID' ) );
    }

    /**
     * Get the name of the icon of a doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Post ID.
     *
     * @return string '' for none.
     */
    public function icon( int $id ): string {
        return (string) get_post_meta( $id, DocStore::ICON_META, true );
    }

    /**
     * Get the sections of a doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $args Arguments of get_children().
     *
     * @return \WP_Post[] By post ID.
     */
    public function sections( array $args ): array {
        return get_children( $args + self::TITLES_ONLY );
    }

    /**
     * Get the docs of a list, by the ID of the one above them.
     *
     * One query, however many docs are above them.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $args Arguments of WP_Query.
     *
     * @return array<int, \WP_Post[]>
     */
    public function by_parent( array $args ): array {
        $children = [];

        foreach ( ( new \WP_Query() )->query( $args + self::TITLES_ONLY ) as $doc ) {
            $children[ (int) $doc->post_parent ][] = $doc;
        }

        return $children;
    }
}
