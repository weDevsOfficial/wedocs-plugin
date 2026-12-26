<?php

namespace WeDevs\WeDocs\Stores;

/**
 * Reads and writes what readers think of a doc: votes, comments and who voted.
 *
 * Everything stays where the endpoints of 2.x keep it, so the old and the new
 * ones count together and know each other's voters.
 *
 * @since WEDOCS_SINCE
 */
class FeedbackStore {

    /**
     * Meta key of the counter by vote.
     *
     * @var array<string, string>
     */
    const COUNT_META = [
        'yes' => 'positive',
        'no'  => 'negative',
    ];

    /**
     * Start of the doc meta key that holds the vote of a user. The user ID follows.
     *
     * @var string
     */
    const USER_VOTE_META = 'wedocs_helpful_vote_user_';

    /**
     * Name of the cookie, and of the user meta, that lists the IDs of the docs voted on.
     *
     * @var string
     */
    const VOTED_DOCS = 'wedocs_response';

    /**
     * Meta key of the comments left with a vote.
     *
     * @var string
     */
    const COMMENTS_META = '_wedocs_helpful_feedback';

    /**
     * Comments that are kept of a doc, the latest ones: they are in one row, read with every other meta of the doc.
     *
     * @var int
     */
    const COMMENTS_KEPT = 100;

    /**
     * Get the votes of a doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $doc_id Post ID.
     *
     * @return array{yes: int, no: int}
     */
    public function counts( int $doc_id ): array {
        return [
            'yes' => (int) get_post_meta( $doc_id, self::COUNT_META['yes'], true ),
            'no'  => (int) get_post_meta( $doc_id, self::COUNT_META['no'], true ),
        ];
    }

    /**
     * Count a vote.
     *
     * @since WEDOCS_SINCE
     *
     * @param int    $doc_id Post ID.
     * @param string $vote   `yes` or `no`.
     *
     * @return bool Whether it was counted.
     */
    public function add_vote( int $doc_id, string $vote ): bool {
        return $this->change_meta(
            $doc_id,
            self::COUNT_META[ $vote ],
            static function ( $count ) {
                return (int) $count + 1;
            }
        );
    }

    /**
     * Whether this reader voted on a doc before, through any endpoint.
     *
     * @since WEDOCS_SINCE
     *
     * @param int    $doc_id  Post ID.
     * @param int    $user_id User ID, 0 for a visitor.
     * @param string $ip      Address of the reader, '' when it is unknown.
     *
     * @return bool
     */
    public function has_voted( int $doc_id, int $user_id, string $ip ): bool {
        if ( in_array( $doc_id, $this->voted_in_cookie(), true ) ) {
            return true;
        }

        if ( ! $user_id ) {
            return (bool) wedocs_has_anonymous_voted( $doc_id, $ip );
        }

        return get_post_meta( $doc_id, self::USER_VOTE_META . $user_id, true ) || in_array( $doc_id, $this->voted_by_user( $user_id ), true );
    }

    /**
     * Remember that this reader voted on a doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param int    $doc_id  Post ID.
     * @param string $vote    `yes` or `no`.
     * @param int    $user_id User ID, 0 for a visitor.
     * @param string $ip      Address of the reader, '' when it is unknown.
     *
     * @return void
     */
    public function remember_vote( int $doc_id, string $vote, int $user_id, string $ip ): void {
        if ( $user_id ) {
            // The ajax actions and the block read the first. The second is of votes cast before 3.0.
            update_post_meta( $doc_id, self::USER_VOTE_META . $user_id, $vote );
            update_user_meta( $user_id, self::VOTED_DOCS, implode( ',', array_merge( $this->voted_by_user( $user_id ), [ $doc_id ] ) ) );
        } else {
            wedocs_record_anonymous_vote( $doc_id, $ip, $vote );
        }

        if ( ! headers_sent() ) {
            setcookie( self::VOTED_DOCS, implode( ',', array_merge( $this->voted_in_cookie(), [ $doc_id ] ) ), time() + WEEK_IN_SECONDS, COOKIEPATH, COOKIE_DOMAIN );
        }
    }

    /**
     * Add a comment to a doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param int    $doc_id Post ID.
     * @param string $text   Comment.
     * @param string $ip     Address of the reader.
     *
     * @return bool Whether it was stored.
     */
    public function add_comment( int $doc_id, string $text, string $ip ): bool {
        $comment = [
            'feedback' => $text,
            'date'     => current_time( 'mysql' ),
            'ip'       => $ip,
        ];

        return $this->change_meta(
            $doc_id,
            self::COMMENTS_META,
            static function ( $comments ) use ( $comment ) {
                return array_slice( array_merge( is_array( $comments ) ? $comments : [], [ $comment ] ), -self::COMMENTS_KEPT );
            }
        );
    }

    /**
     * Get the votes of every published doc that has any, the newest doc first.
     *
     * @since WEDOCS_SINCE
     *
     * @return array<int, array{yes: int, no: int, vendor: bool}> By post ID.
     */
    public function all_counts(): array {
        global $wpdb;

        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT p.ID,
                        SUM( IF( pm.meta_key = %s, CAST( pm.meta_value AS UNSIGNED ), 0 ) ) AS yes_votes,
                        SUM( IF( pm.meta_key = %s, CAST( pm.meta_value AS UNSIGNED ), 0 ) ) AS no_votes,
                        EXISTS( SELECT 1 FROM {$wpdb->postmeta} v WHERE v.post_id = p.ID AND v.meta_key = %s AND v.meta_value = '1' ) AS vendor
                 FROM {$wpdb->posts} p
                 INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key IN ( %s, %s )
                 WHERE p.post_type = 'docs' AND p.post_status = 'publish'
                 GROUP BY p.ID, p.post_date
                 HAVING yes_votes > 0 OR no_votes > 0
                 ORDER BY p.post_date DESC",
                self::COUNT_META['yes'],
                self::COUNT_META['no'],
                DocStore::VENDOR_META,
                self::COUNT_META['yes'],
                self::COUNT_META['no']
            )
        );

        $counts = [];

        foreach ( $rows as $row ) {
            $counts[ (int) $row->ID ] = [
                'yes'    => (int) $row->yes_votes,
                'no'     => (int) $row->no_votes,
                'vendor' => (bool) $row->vendor,
            ];
        }

        return $counts;
    }

    /**
     * Get the address that feedback on docs is mailed to.
     *
     * @since WEDOCS_SINCE
     *
     * @return string The one of the settings, the administrator's when none was saved.
     */
    public function mail_recipient(): string {
        return (string) wedocs_get_general_settings( 'email_to', get_option( 'admin_email' ) );
    }

    /**
     * Change a meta value that several readers may change at the same moment.
     *
     * The write names the value it was made from. When another request was
     * faster, nothing is written and the change is made again from the new
     * value, so neither is lost. Only the very first value of a doc has no
     * such guard: two requests that both find none can leave two rows, of
     * which counts() reads one.
     *
     * @since WEDOCS_SINCE
     *
     * @param int      $doc_id Post ID.
     * @param string   $key    Meta key.
     * @param callable $change Gets the stored value, '' for none, and returns the new one.
     *
     * @return bool Whether it was written.
     */
    private function change_meta( int $doc_id, string $key, callable $change ): bool {
        for ( $attempt = 0; $attempt < 5; $attempt++ ) {
            $stored = get_post_meta( $doc_id, $key, true );
            $value  = wp_slash( $change( $stored ) );

            if ( metadata_exists( 'post', $doc_id, $key ) ? update_post_meta( $doc_id, $key, $value, $stored ) : add_post_meta( $doc_id, $key, $value, true ) ) {
                return true;
            }

            wp_cache_delete( $doc_id, 'post_meta' );
        }

        return false;
    }

    /**
     * Get the docs a user voted on through REST.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $user_id User ID.
     *
     * @return int[]
     */
    private function voted_by_user( int $user_id ): array {
        return array_filter( wp_parse_id_list( get_user_meta( $user_id, self::VOTED_DOCS, true ) ) );
    }

    /**
     * Get the docs this browser voted on.
     *
     * @since WEDOCS_SINCE
     *
     * @return int[]
     */
    private function voted_in_cookie(): array {
        return isset( $_COOKIE[ self::VOTED_DOCS ] ) ? array_filter( wp_parse_id_list( sanitize_text_field( wp_unslash( $_COOKIE[ self::VOTED_DOCS ] ) ) ) ) : [];
    }
}
