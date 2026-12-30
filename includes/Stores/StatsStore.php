<?php

namespace WeDevs\WeDocs\Stores;

/**
 * Counts views, votes and searches per day, and the words readers search for.
 *
 * Both tables hold sums only: nothing in them says who the reader was.
 *
 * Counting happens while a reader waits for a page, so a write that fails says
 * nothing and stops nothing. Until the tables exist nothing is written.
 *
 * @since WEDOCS_SINCE
 */
class StatsStore {

    /**
     * Option holding the first day that was counted, as `Y-m-d`.
     *
     * @var string
     */
    const SINCE_OPTION = 'wedocs_stats_since';

    /**
     * Option with the release the tables of this site are from.
     *
     * Not `wedocs_version`: that one says which updates of the data are done.
     *
     * @var string
     */
    const VERSION_OPTION = 'wedocs_db_version';

    /**
     * Search terms that are kept. The ones nobody searched for the longest go first.
     *
     * @var int
     */
    const MAX_TERMS = 1000;

    /**
     * Characters of a search term that are kept.
     *
     * @var int
     */
    const TERM_LENGTH = 100;

    /**
     * Get the first day that was counted, in the time zone of the site.
     *
     * @since WEDOCS_SINCE
     *
     * @return string `Y-m-d`, '' while the tables do not exist.
     */
    public function since(): string {
        return (string) get_option( self::SINCE_OPTION, '' );
    }

    /**
     * Whether the tables are as this version of weDocs needs them.
     *
     * Tables of a newer weDocs count too: an older one must not change them back.
     *
     * @since WEDOCS_SINCE
     *
     * @return bool
     */
    public function is_current(): bool {
        return version_compare( (string) get_option( self::VERSION_OPTION, '0' ), WEDOCS_DB_VERSION, '>=' );
    }

    /**
     * Create the tables or bring them up to date, and start counting today
     * when they were not there.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function create_tables(): void {
        global $wpdb;

        if ( $this->is_current() && $this->since() && $this->has_tables() ) {
            return;
        }

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $shown   = $wpdb->suppress_errors();
        $collate = $wpdb->get_charset_collate();

        dbDelta(
            "CREATE TABLE {$wpdb->prefix}wedocs_stats (
day date NOT NULL,
metric varchar(20) NOT NULL,
object_id bigint(20) unsigned NOT NULL DEFAULT 0,
total bigint(20) unsigned NOT NULL DEFAULT 0,
PRIMARY KEY  (day,metric,object_id)
) $collate;
CREATE TABLE {$wpdb->prefix}wedocs_search_terms (
term varchar(100) NOT NULL,
searches bigint(20) unsigned NOT NULL DEFAULT 0,
results int(10) unsigned NOT NULL DEFAULT 0,
last_searched datetime NOT NULL,
PRIMARY KEY  (term),
KEY last_searched (last_searched)
) $collate;"
        );

        $wpdb->suppress_errors( $shown );

        // A database user without the right to create tables: tried again later.
        if ( $this->has_tables() ) {
            update_option( self::VERSION_OPTION, WEDOCS_DB_VERSION, true );

            if ( ! $this->since() ) {
                update_option( self::SINCE_OPTION, current_time( 'Y-m-d' ), true );
            }
        }
    }

    /**
     * Add one to a number of today.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $metric    `view`, `vote_yes`, `vote_no`, `search` or `search_none`.
     * @param int    $object_id Post ID of the doc, 0 when it is about none.
     *
     * @return void
     */
    public function add( string $metric, int $object_id = 0 ): void {
        global $wpdb;

        $this->write(
            $wpdb->prepare(
                "INSERT INTO {$wpdb->prefix}wedocs_stats ( day, metric, object_id, total )
                 VALUES ( %s, %s, %d, 1 )
                 ON DUPLICATE KEY UPDATE total = total + 1",
                current_time( 'Y-m-d' ),
                $metric,
                $object_id
            )
        );
    }

    /**
     * Count a search for some words.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $term    Words, at most TERM_LENGTH characters.
     * @param int    $results Docs that were found.
     *
     * @return void
     */
    public function add_term( string $term, int $results ): void {
        global $wpdb;

        $now  = current_time( 'mysql' );
        $rows = $this->write(
            $wpdb->prepare(
                "INSERT INTO {$wpdb->prefix}wedocs_search_terms ( term, searches, results, last_searched )
                 VALUES ( %s, 1, %d, %s )
                 ON DUPLICATE KEY UPDATE searches = searches + 1, results = %d, last_searched = %s",
                $term,
                $results,
                $now,
                $results,
                $now
            )
        );

        // MySQL answers 1 for a new row and 2 for one it changed. Only a new one can be too many.
        if ( 1 !== $rows ) {
            return;
        }

        $extra = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}wedocs_search_terms" ) - self::MAX_TERMS;

        if ( $extra > 0 ) {
            // Not the new one, when others have the same time.
            $this->write( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}wedocs_search_terms WHERE term <> %s ORDER BY last_searched LIMIT %d", $term, $extra ) );
        }
    }

    /**
     * Get the totals of each day from a day on.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $from First day, `Y-m-d`.
     *
     * @return array<string, array<string, int>> Totals by metric, by day. What was not counted has no entry.
     */
    public function by_day( string $from ): array {
        global $wpdb;

        $totals = [];

        foreach ( $this->read(
            $wpdb->prepare(
                "SELECT day, metric, SUM( total ) AS total
                 FROM {$wpdb->prefix}wedocs_stats
                 WHERE day >= %s
                 GROUP BY day, metric",
                $from
            )
        ) as $row ) {
            $totals[ $row->day ][ $row->metric ] = (int) $row->total;
        }

        return $totals;
    }

    /**
     * Get the views and votes of each published doc from a day on.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $from First day, `Y-m-d`.
     *
     * @return array<int, array{views: int, yes: int, no: int}> By post ID.
     */
    public function by_doc( string $from ): array {
        global $wpdb;

        $docs = [];

        foreach ( $this->read(
            $wpdb->prepare(
                "SELECT s.object_id,
                        SUM( IF( s.metric = 'view', s.total, 0 ) ) AS views,
                        SUM( IF( s.metric = 'vote_yes', s.total, 0 ) ) AS yes_votes,
                        SUM( IF( s.metric = 'vote_no', s.total, 0 ) ) AS no_votes
                 FROM {$wpdb->prefix}wedocs_stats s
                 INNER JOIN {$wpdb->posts} p ON p.ID = s.object_id
                 WHERE s.day >= %s AND p.post_type = 'docs' AND p.post_status = 'publish'
                 GROUP BY s.object_id",
                $from
            )
        ) as $row ) {
            $docs[ (int) $row->object_id ] = [
                'views' => (int) $row->views,
                'yes'   => (int) $row->yes_votes,
                'no'    => (int) $row->no_votes,
            ];
        }

        return $docs;
    }

    /**
     * Get the terms that found nothing the last time, the most searched first.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $from  Leave out what was searched for the last time before this day, `Y-m-d`.
     * @param int    $limit How many.
     *
     * @return object[] Rows with term, searches (all that were counted) and last_searched.
     */
    public function terms_without_result( string $from, int $limit ): array {
        global $wpdb;

        return $this->read(
            $wpdb->prepare(
                "SELECT term, searches, last_searched
                 FROM {$wpdb->prefix}wedocs_search_terms
                 WHERE results = 0 AND last_searched >= %s
                 ORDER BY searches DESC, last_searched DESC
                 LIMIT %d",
                $from,
                $limit
            )
        );
    }

    /**
     * Delete what is older than a day.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $day First day to keep, `Y-m-d`.
     *
     * @return void
     */
    public function delete_before( string $day ): void {
        global $wpdb;

        $this->write( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}wedocs_stats WHERE day < %s", $day ) );
        $this->write( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}wedocs_search_terms WHERE last_searched < %s", $day ) );
    }

    /**
     * Whether both tables exist.
     *
     * @since WEDOCS_SINCE
     *
     * @return bool
     */
    private function has_tables(): bool {
        global $wpdb;

        $shown = $wpdb->suppress_errors();
        $found = false !== $wpdb->query( "SELECT 1 FROM {$wpdb->prefix}wedocs_stats LIMIT 1" )
            && false !== $wpdb->query( "SELECT 1 FROM {$wpdb->prefix}wedocs_search_terms LIMIT 1" );

        $wpdb->suppress_errors( $shown );

        return $found;
    }

    /**
     * Run a prepared write, without a word when it fails.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $sql Prepared SQL.
     *
     * @return int Rows it touched, 0 when it failed.
     */
    private function write( string $sql ): int {
        global $wpdb;

        if ( ! $this->since() ) {
            return 0;
        }

        $shown = $wpdb->suppress_errors();
        $rows  = $wpdb->query( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- the callers prepare it.

        $wpdb->suppress_errors( $shown );

        return (int) $rows;
    }

    /**
     * Run a prepared read.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $sql Prepared SQL.
     *
     * @return object[] Rows, none when it failed.
     */
    private function read( string $sql ): array {
        global $wpdb;

        if ( ! $this->since() ) {
            return [];
        }

        $shown = $wpdb->suppress_errors();
        $rows  = $wpdb->get_results( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- the callers prepare it.

        $wpdb->suppress_errors( $shown );

        return (array) $rows;
    }
}
