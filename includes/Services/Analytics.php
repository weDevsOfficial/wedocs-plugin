<?php

namespace WeDevs\WeDocs\Services;

use WeDevs\WeDocs\Models\Doc;
use WeDevs\WeDocs\Stores\AnalyticsStore;
use WeDevs\WeDocs\Stores\DocStore;
use WeDevs\WeDocs\Stores\FeedbackStore;
use WeDevs\WeDocs\Stores\SearchStore;

/**
 * The numbers of the dashboard, and the views they count.
 *
 * WeDevs\WeDocs\Analytics still counts the views. maybe_count_view() is here
 * for when it goes, and nothing hooks it yet.
 *
 * @since WEDOCS_SINCE
 */
class Analytics {

    /**
     * Docs in each list of the dashboard.
     *
     * @var int
     */
    const LISTED = 5;

    /**
     * Analytics store.
     *
     * @var AnalyticsStore
     */
    private $store;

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
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param AnalyticsStore $store    Analytics store.
     * @param FeedbackStore  $feedback Feedback store.
     * @param DocStore       $docs     Doc store.
     * @param SearchStore    $search   Search store.
     */
    public function __construct( AnalyticsStore $store, FeedbackStore $feedback, DocStore $docs, SearchStore $search ) {
        $this->store    = $store;
        $this->feedback = $feedback;
        $this->docs     = $docs;
        $this->search   = $search;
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
        if ( ! is_singular( Doc::POST_TYPE ) || is_preview() || is_feed() ) {
            return;
        }

        $doc_id     = get_queried_object_id();
        $user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';

        if ( ! $doc_id || current_user_can( 'edit_post', $doc_id ) || preg_match( '/bot|crawl|spider|slurp|facebookexternalhit|mediapartners/i', $user_agent ) ) {
            return;
        }

        $this->store->add_view( $doc_id, md5( wedocs_get_client_ip() . $user_agent ) );
    }

    /**
     * Get the numbers of the dashboard.
     *
     * @since WEDOCS_SINCE
     *
     * @return array
     */
    public function stats(): array {
        $totals = $this->store->totals();
        $votes  = $this->feedback->all_counts();
        $yes    = array_sum( array_column( $votes, 'yes' ) );
        $no     = array_sum( array_column( $votes, 'no' ) );
        $viewed = $this->store->most_viewed( self::LISTED );
        $scores = [];

        foreach ( $votes as $doc_id => $counts ) {
            if ( $counts['yes'] > $counts['no'] ) {
                $scores[ $doc_id ] = $counts['yes'] - $counts['no'];
            }
        }

        arsort( $scores );

        $helpful = array_slice( array_keys( $scores ), 0, self::LISTED );
        $recent  = $this->store->last_modified( self::LISTED );

        $listed = array_unique( array_merge( array_keys( $viewed ), $helpful, $recent ) );

        // All at once; each is found in memory afterwards.
        $this->docs->find_many( $listed );
        $this->search->load_ancestors( $listed );

        $data = [
            'totals'       => [
                'docs'         => $totals['published'] + $totals['drafts'],
                'articles'     => $totals['articles'],
                'published'    => $totals['published'],
                'drafts'       => $totals['drafts'],
                'views'        => $totals['views'],
                'positive'     => $yes,
                'negative'     => $no,
                'helpful_rate' => $this->percentage( $yes, $no ),
                'contributors' => $totals['contributors'],
            ],
            'popular'      => [],
            'most_helpful' => [],
            'recent'       => [],
            'pro_active'   => wedocs_is_pro_active(),
        ];

        foreach ( $viewed as $doc_id => $views ) {
            $data['popular'][] = $this->row( $doc_id ) + [ 'views' => $views ];
        }

        foreach ( $helpful as $doc_id ) {
            $data['most_helpful'][] = $this->row( $doc_id ) + [
                'positive'   => $votes[ $doc_id ]['yes'],
                'negative'   => $votes[ $doc_id ]['no'],
                'percentage' => $this->percentage( $votes[ $doc_id ]['yes'], $votes[ $doc_id ]['no'] ),
            ];
        }

        foreach ( $recent as $doc_id ) {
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

        // Documented in includes/Analytics.php.
        return apply_filters( 'wedocs_dashboard_stats', $data );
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
