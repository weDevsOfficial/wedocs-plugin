<?php

namespace WeDevs\WeDocs\Stores;

use WeDevs\WeDocs\Models\Doc;

/**
 * Counts page views of docs and reads the numbers of the dashboard.
 *
 * @since WEDOCS_SINCE
 */
class AnalyticsStore {

    /**
     * Meta key holding the number of views of a doc.
     *
     * @var string
     */
    const VIEWS_META = 'wedocs_views';

    /**
     * Count a view, once in 6 hours for the same visitor.
     *
     * Added up by the database, so that no view is lost when many readers come
     * at the same moment, and without the meta hooks: they would empty the
     * query caches of the site on every page view.
     *
     * @since WEDOCS_SINCE
     *
     * @param int    $doc_id  Post ID.
     * @param string $visitor What tells this visitor from others, as a hash.
     *
     * @return void
     */
    public function add_view( int $doc_id, string $visitor ): void {
        global $wpdb;

        $key = 'wedocs_view_' . $doc_id . '_' . $visitor;

        if ( get_transient( $key ) ) {
            return;
        }

        set_transient( $key, 1, 6 * HOUR_IN_SECONDS );

        $updated = $wpdb->query(
            $wpdb->prepare(
                "UPDATE {$wpdb->postmeta}
                 SET meta_value = CAST( meta_value AS UNSIGNED ) + 1
                 WHERE post_id = %d AND meta_key = %s
                 LIMIT 1",
                $doc_id,
                self::VIEWS_META
            )
        );

        if ( $updated ) {
            wp_cache_delete( $doc_id, 'post_meta' );
        } else {
            add_post_meta( $doc_id, self::VIEWS_META, 1, true );
        }
    }

    /**
     * Get the views of a doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $doc_id Post ID.
     *
     * @return int
     */
    public function views( int $doc_id ): int {
        return (int) get_post_meta( $doc_id, self::VIEWS_META, true );
    }

    /**
     * Get the totals of the site.
     *
     * Docs are counted at the top of the tree, private ones as published.
     * Articles are what sits below a section.
     *
     * @since WEDOCS_SINCE
     *
     * @return array{published: int, drafts: int, articles: int, views: int, contributors: int}
     */
    public function totals(): array {
        global $wpdb;

        $docs = $wpdb->get_row(
            "SELECT
                SUM( post_status IN ( 'publish', 'private' ) ) AS published,
                SUM( post_status IN ( 'draft', 'pending', 'future' ) ) AS drafts
             FROM {$wpdb->posts}
             WHERE post_type = 'docs' AND post_parent = 0
               AND post_status IN ( 'publish', 'private', 'draft', 'pending', 'future' )"
        );

        $articles = $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->posts} a
             INNER JOIN {$wpdb->posts} s ON s.ID = a.post_parent
             WHERE a.post_type = 'docs'
               AND a.post_status IN ( 'publish', 'private', 'draft', 'pending', 'future' )
               AND s.post_type = 'docs' AND s.post_parent <> 0"
        );

        $views = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT SUM( CAST( pm.meta_value AS UNSIGNED ) )
                 FROM {$wpdb->postmeta} pm
                 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
                 WHERE pm.meta_key = %s AND p.post_type = 'docs' AND p.post_status = 'publish'",
                self::VIEWS_META
            )
        );

        $contributors = $wpdb->get_var(
            "SELECT COUNT( DISTINCT post_author ) FROM {$wpdb->posts}
             WHERE post_type = 'docs' AND post_status = 'publish'"
        );

        return [
            'published'    => (int) $docs->published,
            'drafts'       => (int) $docs->drafts,
            'articles'     => (int) $articles,
            'views'        => (int) $views,
            'contributors' => (int) $contributors,
        ];
    }

    /**
     * Get the published docs with the most views.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $limit How many.
     *
     * @return array<int, int> Views by post ID, the most viewed first.
     */
    public function most_viewed( int $limit ): array {
        global $wpdb;

        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT p.ID, CAST( pm.meta_value AS UNSIGNED ) AS views
                 FROM {$wpdb->posts} p
                 INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = %s
                 WHERE p.post_type = 'docs' AND p.post_status = 'publish'
                 HAVING views > 0
                 ORDER BY views DESC
                 LIMIT %d",
                self::VIEWS_META,
                $limit
            )
        );

        return array_map( 'intval', array_column( $rows, 'views', 'ID' ) );
    }

    /**
     * Get the docs that were changed last.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $limit How many.
     *
     * @return int[] Post IDs, the last changed first.
     */
    public function last_modified( int $limit ): array {
        $ids = get_posts(
            [
                'post_type'      => Doc::POST_TYPE,
                'post_status'    => [ 'publish', 'draft', 'pending', 'private' ],
                'posts_per_page' => $limit,
                'orderby'        => 'modified',
                'order'          => 'DESC',
                'fields'         => 'ids',
            ]
        );

        return array_map( 'intval', $ids );
    }
}
