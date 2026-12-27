<?php

namespace WeDevs\WeDocs\Services;

use WeDevs\WeDocs\Framework\Contracts\Hookable;
use WeDevs\WeDocs\Models\Doc;
use WeDevs\WeDocs\Stores\AnalyticsStore;
use WeDevs\WeDocs\Stores\DocStore;
use WeDevs\WeDocs\Stores\FeedbackStore;
use WeDevs\WeDocs\Stores\SearchStore;
use WeDevs\WeDocs\Stores\StatsStore;

/**
 * The numbers of the dashboard, and the views, votes and searches they count.
 *
 * @since WEDOCS_SINCE
 */
class Analytics implements Hookable {

    /**
     * Docs in each list of the dashboard.
     *
     * @var int
     */
    const LISTED = 5;

    /**
     * Days a number is kept: enough for 90 days, the 90 before them, and a year.
     *
     * @var int
     */
    const KEPT_DAYS = 400;

    /**
     * Views and searches of one address that are counted in an hour.
     *
     * More are left out of the numbers of the dashboard, and nothing else
     * happens to them. Behind a proxy all readers have its address, unless the
     * site names theirs with the wedocs_client_ip filter.
     *
     * @var int
     */
    const VIEWS_PER_HOUR    = 600;
    const SEARCHES_PER_HOUR = 120;

    /**
     * What looks personal in a search: an email address, or six digits and more
     * whatever stands between them, such as a phone, card or order number.
     *
     * @var string
     */
    const PERSONAL = '/\S\s*(?:[@＠]|%40)\s*\S|\p{Nd}(?:[^\p{L}\p{Nd}]*\p{Nd}){5}/u';

    /**
     * Analytics store.
     *
     * @var AnalyticsStore
     */
    private $store;

    /**
     * Stats store.
     *
     * @var StatsStore
     */
    private $stats;

    /**
     * Feedback store.
     *
     * @var FeedbackStore
     */
    private $feedback;

    /**
     * Doc store.
     *
     * @var DocStore
     */
    private $docs;

    /**
     * Search store.
     *
     * @var SearchStore
     */
    private $search;

    /**
     * Who may read which doc.
     *
     * @var DocAccess
     */
    private $access;

    /**
     * Rate limiter.
     *
     * @var RateLimiter
     */
    private $limiter;

    /**
     * Post ID of the doc on this page, when its view is still to be counted.
     *
     * @var int
     */
    private $uncounted = 0;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param AnalyticsStore $store    Analytics store.
     * @param StatsStore     $stats    Stats store.
     * @param FeedbackStore  $feedback Feedback store.
     * @param DocStore       $docs     Doc store.
     * @param SearchStore    $search   Search store.
     * @param DocAccess      $access   Who may read which doc.
     * @param RateLimiter    $limiter  Rate limiter.
     */
    public function __construct( AnalyticsStore $store, StatsStore $stats, FeedbackStore $feedback, DocStore $docs, SearchStore $search, DocAccess $access, RateLimiter $limiter ) {
        $this->store    = $store;
        $this->stats    = $stats;
        $this->feedback = $feedback;
        $this->docs     = $docs;
        $this->search   = $search;
        $this->access   = $access;
        $this->limiter  = $limiter;
    }

    /**
     * Add the service's actions and filters.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_hooks(): void {
        add_action( 'admin_init', [ $this, 'start_counting' ] );
        add_action( 'template_redirect', [ $this, 'maybe_count_view' ] );
        add_action( 'template_redirect', [ $this, 'maybe_count_search_page' ] );
        add_action( 'wedocs_helpful_feedback_voted', [ $this, 'count_vote' ], 10, 2 );
        // What WordPress runs once a day to empty the Trash.
        add_action( 'wp_scheduled_delete', [ $this, 'delete_old' ] );
    }

    /**
     * Create or update the tables on a site that was updated: only an activation runs the installer.
     *
     * For `admin_init`.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function start_counting() {
        if ( ! $this->stats->is_current() || ! $this->stats->since() ) {
            $this->stats->create_tables();
        }
    }

    /**
     * Count the view of a doc page: not a preview or feed, not by a crawler,
     * and not by somebody who can edit the doc.
     *
     * For `template_redirect`.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function maybe_count_view() {
        // Nor the picture of a template in the settings.
        if ( ! is_singular( Doc::POST_TYPE ) || is_preview() || is_feed() || isset( $_GET[ DocTemplates::PREVIEW ] ) ) {
            return;
        }

        $doc_id = get_queried_object_id();

        // A browser can load a page before its link is clicked, and never show it.
        if ( $doc_id && $this->is_early() ) {
            $this->uncounted = current_user_can( 'edit_post', $doc_id ) ? 0 : $doc_id;
            return;
        }

        $this->count_view( $doc_id );
    }

    /**
     * Get the doc of this page when it was loaded early, so that its view is
     * still to be counted.
     *
     * @since WEDOCS_SINCE
     *
     * @return int Post ID, 0 for none.
     */
    public function uncounted(): int {
        return $this->uncounted;
    }

    /**
     * Count the view of a doc. Not one by a crawler, or by somebody who can
     * edit the doc, and one visitor once.
     *
     * Never tells the caller whether it was counted.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $doc_id Post ID of a doc the reader may read.
     *
     * @return void
     */
    public function count_view( int $doc_id ): void {
        if ( ! $doc_id || current_user_can( 'edit_post', $doc_id ) || $this->is_crawler() ) {
            return;
        }

        // With the browser: readers can share an address. A caller can name any
        // browser, so an address also has a limit.
        $visitor = md5( wedocs_get_client_ip() . $this->user_agent() );

        if ( $this->store->has_viewed( $doc_id, $visitor ) || $this->limiter->hit( 'count_view', self::VIEWS_PER_HOUR, HOUR_IN_SECONDS ) ) {
            return;
        }

        $this->store->add_view( $doc_id, $visitor );
        $this->stats->add( 'view', $doc_id );
    }

    /**
     * Count the page with the results of a docs search: the search widgets, and
     * the search field of the docs without JavaScript.
     *
     * For `template_redirect`.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function maybe_count_search_page() {
        global $wp_query;

        // A search of the whole site is not one of the docs. The next pages are the same search.
        if ( ! is_search() || is_paged() || is_feed() || [ Doc::POST_TYPE ] !== (array) get_query_var( 'post_type' ) ) {
            return;
        }

        $this->count_search( get_search_query( false ), (int) $wp_query->found_posts );
    }

    /**
     * Count a finished search of the docs. Not one by a crawler, or by somebody
     * who can edit docs.
     *
     * Never tells the caller whether it was counted.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $words   What was searched for.
     * @param int    $results Docs that were found.
     *
     * @return void
     */
    public function count_search( string $words, int $results ): void {
        $text = sanitize_text_field( $words );

        // The shortest search there is, see Search::quick().
        if ( strlen( $text ) < 2 || current_user_can( 'edit_docs' ) || $this->is_crawler() || $this->limiter->hit( 'count_search', self::SEARCHES_PER_HOUR, HOUR_IN_SECONDS ) ) {
            return;
        }

        $this->stats->add( 'search' );

        if ( $results < 1 ) {
            $this->stats->add( 'search_none' );
        }

        // Not 0: personal, or no valid text. The search counts, its words are not kept.
        if ( 0 !== preg_match( self::PERSONAL, $words ) ) {
            return;
        }

        $text = function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );

        $this->stats->add_term( trim( mb_substr( $text, 0, StatsStore::TERM_LENGTH ) ), max( 0, $results ) );
    }

    /**
     * Count a vote on a doc that was just stored.
     *
     * For `wedocs_helpful_feedback_voted`. Voting has limited them by then.
     *
     * @since WEDOCS_SINCE
     *
     * @param int    $doc_id Post ID.
     * @param string $vote   `yes` or `no`.
     *
     * @return void
     */
    public function count_vote( $doc_id, $vote ) {
        $this->stats->add( 'yes' === $vote ? 'vote_yes' : 'vote_no', (int) $doc_id );
    }

    /**
     * Delete the numbers that no screen shows any more.
     *
     * For `wp_scheduled_delete`.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function delete_old() {
        $this->stats->delete_before( $this->days_ago( self::KEPT_DAYS ) );
    }

    /**
     * Get the numbers of the dashboard.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $days Days to look at, today included.
     *
     * @return array
     */
    public function stats( int $days ): array {
        $from     = $this->days_ago( $days - 1 );
        $previous = $this->days_ago( 2 * $days - 1 );
        $since    = $this->stats->since();
        // Counting began in the middle of the first day, so that day is no full one.
        $compared = $since && $since < $previous;
        $by_day   = $this->stats->by_day( $previous );
        $by_doc   = $this->stats->by_doc( $from );
        $totals   = $this->store->totals();
        $votes    = $this->feedback->all_counts();
        $yes      = array_sum( array_column( $votes, 'yes' ) );
        $no       = array_sum( array_column( $votes, 'no' ) );

        $viewed  = $this->ranked( $by_doc, static fn( $doc ) => $doc['views'] );
        $helpful = $this->ranked( $by_doc, static fn( $doc ) => $doc['yes'] - $doc['no'] );
        // First what readers were not happy with, then what may have got old.
        $needs_work = array_unique(
            array_merge(
                $this->ranked( $by_doc, static fn( $doc ) => $doc['no'] ),
                $this->store->unchanged_since( current_datetime()->modify( '-6 months' )->format( 'Y-m-d H:i:s' ), 4 * self::LISTED )
            )
        );
        $recent     = $this->store->last_modified( 4 * self::LISTED );

        $listed = array_unique( array_merge( $viewed, $helpful, $needs_work, $recent ) );

        // All at once; each is found in memory afterwards.
        $this->docs->find_many( $listed );
        $this->search->load_ancestors( $listed, true );

        $data = [
            'period'       => [
                'days'     => $days,
                'since'    => $since,
                'compared' => $compared,
            ],
            'counts'       => $this->counts( $by_day, $from, $compared ),
            'daily'        => $since ? $this->daily( $by_day, max( $from, $since ) ) : [],
            'totals'       => [
                'docs'         => $totals['published'] + $totals['drafts'],
                'sections'     => $totals['sections'],
                'articles'     => $totals['articles'],
                'published'    => $totals['published'],
                'drafts'       => $totals['drafts'],
                'unpublished'  => $totals['unpublished'],
                'views'        => $totals['views'],
                'positive'     => $yes,
                'negative'     => $no,
                'helpful_rate' => $this->percentage( $yes, $no ),
                'contributors' => $totals['contributors'],
            ],
            'popular'      => [],
            'most_helpful' => [],
            'needs_work'   => [],
            'not_found'    => [],
            'recent'       => [],
            'pro_active'   => wedocs_is_pro_active(),
        ];

        foreach ( $this->readable( $viewed ) as $doc_id ) {
            $data['popular'][] = $this->row( $doc_id ) + [ 'views' => $by_doc[ $doc_id ]['views'] ];
        }

        foreach ( $this->readable( $helpful ) as $doc_id ) {
            $data['most_helpful'][] = $this->row( $doc_id ) + [
                'positive'   => $by_doc[ $doc_id ]['yes'],
                'negative'   => $by_doc[ $doc_id ]['no'],
                'percentage' => $this->percentage( $by_doc[ $doc_id ]['yes'], $by_doc[ $doc_id ]['no'] ),
            ];
        }

        foreach ( $this->readable( $needs_work ) as $doc_id ) {
            $data['needs_work'][] = $this->row( $doc_id ) + [
                'positive' => $by_doc[ $doc_id ]['yes'] ?? 0,
                'negative' => $by_doc[ $doc_id ]['no'] ?? 0,
                'changed'  => get_post_modified_time( 'c', false, $doc_id ),
            ];
        }

        foreach ( $this->stats->terms_without_result( $from, self::LISTED ) as $term ) {
            $data['not_found'][] = [
                'term'     => $term->term,
                'searches' => (int) $term->searches,
                'last'     => mysql2date( 'c', $term->last_searched, false ),
            ];
        }

        foreach ( $this->readable( $recent ) as $doc_id ) {
            $row = $this->row( $doc_id );

            $data['recent'][] = [
                'title'    => '' === $row['title'] ? __( '(no title)', 'wedocs' ) : $row['title'],
                'status'   => get_post_status( $doc_id ),
                'modified' => get_the_modified_date( 'M j, Y', $doc_id ),
                'views'    => $this->store->views( $doc_id ),
                // For a client that writes the date in its own language.
                'changed'  => get_post_modified_time( 'c', false, $doc_id ),
            ] + $row;
        }

        /**
         * Filters the numbers of the dashboard.
         *
         * An add-on puts its own lists here.
         *
         * @since 2.3.0
         *
         * @param array $data Numbers and lists.
         */
        return apply_filters( 'wedocs_dashboard_stats', $data );
    }

    /**
     * The day some days ago, in the time zone of the site.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $days How many.
     *
     * @return string `Y-m-d`.
     */
    private function days_ago( int $days ): string {
        return current_datetime()->modify( "-$days days" )->format( 'Y-m-d' );
    }

    /**
     * Add up the numbers of the days, and of the days before them.
     *
     * @since WEDOCS_SINCE
     *
     * @param array  $by_day   See StatsStore::by_day().
     * @param string $from     First day that is not one of the days before, `Y-m-d`.
     * @param bool   $compared Whether the days before were counted in full.
     *
     * @return array<string, array{now: int, before: int|null}> By metric.
     */
    private function counts( array $by_day, string $from, bool $compared ): array {
        $counts = array_fill_keys(
            [ 'view', 'vote_yes', 'vote_no', 'search', 'search_none' ],
            [
                'now'    => 0,
                'before' => $compared ? 0 : null,
            ]
        );

        foreach ( $by_day as $day => $totals ) {
            $part = $day < $from ? 'before' : 'now';

            foreach ( $totals as $metric => $total ) {
                if ( isset( $counts[ $metric ][ $part ] ) ) {
                    $counts[ $metric ][ $part ] += $total;
                }
            }
        }

        return $counts;
    }

    /**
     * What the graphs draw: every day that was counted, also one without a view or vote.
     *
     * @since WEDOCS_SINCE
     *
     * @param array  $by_day See StatsStore::by_day().
     * @param string $from   First day, `Y-m-d`.
     *
     * @return array[] `{ day, views, yes, no, searches, missed }`
     */
    private function daily( array $by_day, string $from ): array {
        $today = $this->days_ago( 0 );
        $daily = [];

        for ( $day = $from; $day <= $today; $day = gmdate( 'Y-m-d', strtotime( "$day +1 day UTC" ) ) ) {
            $daily[] = [
                'day'   => $day,
                'views' => $by_day[ $day ]['view'] ?? 0,
                'yes'   => $by_day[ $day ]['vote_yes'] ?? 0,
                'no'    => $by_day[ $day ]['vote_no'] ?? 0,
                'searches' => $by_day[ $day ]['search'] ?? 0,
                // Searches without a result.
                'missed' => $by_day[ $day ]['search_none'] ?? 0,
            ];
        }

        return $daily;
    }

    /**
     * Get the docs with the highest score above 0.
     *
     * More than are shown: one that the user may not read is left out later.
     *
     * @since WEDOCS_SINCE
     *
     * @param array[]  $by_doc See StatsStore::by_doc().
     * @param callable $score  Gets the numbers of a doc and returns its score.
     *
     * @return int[] Post IDs, the highest score first.
     */
    private function ranked( array $by_doc, callable $score ): array {
        $scores = array_filter( array_map( $score, $by_doc ), static fn( $points ) => $points > 0 );

        arsort( $scores );

        return array_slice( array_keys( $scores ), 0, 4 * self::LISTED );
    }

    /**
     * Get the first docs of a list that the current user may read.
     *
     * @since WEDOCS_SINCE
     *
     * @param int[] $ids Post IDs.
     *
     * @return int[]
     */
    private function readable( array $ids ): array {
        return array_slice( array_filter( $ids, [ $this->access, 'can_read' ] ), 0, self::LISTED );
    }

    /**
     * What the browser of the reader says it is.
     *
     * @since WEDOCS_SINCE
     *
     * @return string
     */
    private function user_agent(): string {
        return isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
    }

    /**
     * Whether the request comes from a crawler that says so.
     *
     * @since WEDOCS_SINCE
     *
     * @return bool
     */
    private function is_crawler(): bool {
        return (bool) preg_match( '/bot|crawl|spider|slurp|facebookexternalhit|mediapartners/i', $this->user_agent() );
    }

    /**
     * Whether the browser loads the page before the reader has asked for it.
     *
     * @since WEDOCS_SINCE
     *
     * @return bool
     */
    private function is_early(): bool {
        return isset( $_SERVER['HTTP_SEC_PURPOSE'] ) && str_contains( sanitize_text_field( wp_unslash( $_SERVER['HTTP_SEC_PURPOSE'] ) ), 'prefetch' );
    }

    /**
     * What every list of the dashboard says about a doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $doc_id Post ID.
     *
     * @return array
     */
    private function row( int $doc_id ): array {
        return [
            'id'    => $doc_id,
            'title' => $this->docs->find( $doc_id )->get_title(),
            'link'  => get_permalink( $doc_id ),
            'edit'  => get_edit_post_link( $doc_id, 'raw' ),
        ];
    }

    /**
     * Share of "yes" votes, in percent.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $yes "Yes" votes.
     * @param int $no  "No" votes.
     *
     * @return int 0 when there are no votes.
     */
    private function percentage( int $yes, int $no ): int {
        return $yes + $no ? (int) round( $yes / ( $yes + $no ) * 100 ) : 0;
    }
}
