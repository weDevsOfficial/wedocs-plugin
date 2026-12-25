<?php

namespace WeDevs\WeDocs\Stores;

use WeDevs\WeDocs\Models\Doc;

/**
 * Counts page views of docs and reads what the dashboard says about the docs as they are now.
 *
 * The numbers of each day are in StatsStore.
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
     * Whether a visitor has had a view of a doc counted in the last 6 hours.
     *
     * @since WEDOCS_SINCE
     *
     * @param int    $doc_id  Post ID.
     * @param string $visitor What tells this visitor from others, as a hash.
     *
     * @return bool
     */
    public function has_viewed( int $doc_id, string $visitor ): bool {
        return (bool) get_transient( 'wedocs_view_' . $doc_id . '_' . $visitor );
    }

    /**
     * Count a view.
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

        set_transient( 'wedocs_view_' . $doc_id . '_' . $visitor, 1, 6 * HOUR_IN_SECONDS );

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
     * Sections sit in a doc, and articles are what sits below a section.
     *
     * @since WEDOCS_SINCE
     *
     * @return array{published: int, drafts: int, sections: int, articles: int, unpublished: int, views: int, contributors: int}
     *               `drafts` are the docs that are not published, `unpublished` counts sections and articles too.
     */
    public function totals(): array {
        global $wpdb;

        $docs = $wpdb->get_row(
            "SELECT
                SUM( d.post_parent = 0 AND d.post_status IN ( 'publish', 'private' ) ) AS published,
                SUM( d.post_parent = 0 AND d.post_status IN ( 'draft', 'pending', 'future' ) ) AS drafts,
                SUM( above.post_parent = 0 ) AS sections,
                SUM( above.post_parent <> 0 ) AS articles,
                SUM( d.post_status IN ( 'draft', 'pending', 'future' ) ) AS unpublished
             FROM {$wpdb->posts} d
             LEFT JOIN {$wpdb->posts} above ON above.ID = d.post_parent AND above.post_type = 'docs'
             WHERE d.post_type = 'docs'
               AND d.post_status IN ( 'publish', 'private', 'draft', 'pending', 'future' )"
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
            'sections'     => (int) $docs->sections,
            'articles'     => (int) $docs->articles,
            'unpublished'  => (int) $docs->unpublished,
            'views'        => (int) $views,
            'contributors' => (int) $contributors,
        ];
    }

    /**
     * Get the published docs with nothing below them that were not changed for the longest.
     *
     * A doc or a section that only holds others has no text that gets old.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $before Changed for the last time before this moment, `Y-m-d H:i:s` in the time zone of the site.
     * @param int    $limit  How many.
     *
     * @return int[] Post IDs, the oldest change first.
     */
    public function unchanged_since( string $before, int $limit ): array {
        global $wpdb;

        $ids = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT p.ID FROM {$wpdb->posts} p
                 WHERE p.post_type = 'docs' AND p.post_status = 'publish'
                   AND p.post_modified > '1970-01-01' AND p.post_modified < %s
                   AND NOT EXISTS(
                       SELECT 1 FROM {$wpdb->posts} c
                       WHERE c.post_parent = p.ID AND c.post_type = 'docs' AND c.post_status <> 'trash'
                   )
                 ORDER BY p.post_modified, p.ID
                 LIMIT %d",
                $before,
                $limit
            )
        );

        return array_map( 'intval', $ids );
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
