<?php

namespace WeDevs\WeDocs\Stores;

/**
 * Finds the pages and posts of the site that show something of weDocs.
 *
 * @since WEDOCS_SINCE
 */
class PageStore {

    /**
     * Most pages that are looked at.
     *
     * @var int
     */
    const MOST = 200;

    /**
     * Get the pages and posts whose text has one of these pieces.
     *
     * @since WEDOCS_SINCE
     *
     * @param string[] $pieces Texts, such as `[wedocs`.
     *
     * @return \WP_Post[] By title. The ones in Trash are left out.
     */
    public function with_text( array $pieces ): array {
        global $wpdb;

        if ( ! $pieces ) {
            return [];
        }

        $like = implode( ' OR ', array_fill( 0, count( $pieces ), 'post_content LIKE %s' ) );
        $args = array_map( static fn( $piece ) => '%' . $wpdb->esc_like( $piece ) . '%', array_values( $pieces ) );

        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $like holds placeholders only, and the settings screen asks once.
        $ids = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ( 'page', 'post' ) AND post_status IN ( 'publish', 'future', 'draft', 'pending', 'private' ) AND ( $like ) ORDER BY post_title LIMIT %d",
                array_merge( $args, [ self::MOST ] )
            )
        );
        // phpcs:enable

        _prime_post_caches( $ids, false, false );

        return array_values( array_filter( array_map( 'get_post', $ids ) ) );
    }

    /**
     * Get the pages that are drawn by Elementor, which does not read their text.
     *
     * @since WEDOCS_SINCE
     *
     * @return int[] IDs. None while Elementor is off.
     */
    public function built_with_elementor(): array {
        if ( ! did_action( 'elementor/loaded' ) ) {
            return [];
        }

        return get_posts(
            [
                'post_type'      => 'page',
                'post_status'    => 'any',
                'posts_per_page' => self::MOST,
                'fields'         => 'ids',
                'meta_key'       => '_elementor_edit_mode', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- once, on the settings screen.
                'meta_value'     => 'builder', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
            ]
        );
    }
}
