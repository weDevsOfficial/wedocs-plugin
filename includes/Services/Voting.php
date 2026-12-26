<?php

namespace WeDevs\WeDocs\Services;

use WeDevs\WeDocs\Stores\DocStore;
use WeDevs\WeDocs\Stores\FeedbackStore;

/**
 * "Was this helpful?": votes on docs, and the comments left with them.
 *
 * @since WEDOCS_SINCE
 */
class Voting {

    /**
     * Votes one address may send in an hour.
     *
     * @var int
     */
    const VOTES_PER_HOUR = 60;

    /**
     * Comments one address may send in an hour.
     *
     * @var int
     */
    const COMMENTS_PER_HOUR = 5;

    /**
     * Characters that are kept of a comment.
     *
     * @var int
     */
    const COMMENT_LENGTH = 2000;

    /**
     * Times one address may ask for the most helpful docs in a minute.
     *
     * @var int
     */
    const READS_PER_MINUTE = 300;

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
     * Doc visibility.
     *
     * @var DocVisibility
     */
    private $visibility;

    /**
     * Doc access.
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
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param FeedbackStore $feedback   Feedback store.
     * @param DocStore      $docs       Doc store.
     * @param DocVisibility $visibility Doc visibility.
     * @param DocAccess     $access     Doc access.
     * @param RateLimiter   $limiter    Rate limiter.
     */
    public function __construct( FeedbackStore $feedback, DocStore $docs, DocVisibility $visibility, DocAccess $access, RateLimiter $limiter ) {
        $this->feedback   = $feedback;
        $this->docs       = $docs;
        $this->visibility = $visibility;
        $this->access     = $access;
        $this->limiter    = $limiter;
    }

    /**
     * Whether the current reader may give feedback on a doc: one that is
     * published or private, and that they can read.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $doc_id Post ID.
     *
     * @return true|\WP_Error
     */
    public function allowed( int $doc_id ) {
        $doc = $this->docs->find( $doc_id );

        if ( ! $doc ) {
            return new \WP_Error( 'rest_doc_invalid_id', __( 'Invalid doc ID.', 'wedocs' ), [ 'status' => 404 ] );
        }

        if ( 'private' === $doc->get_status() && ! is_user_logged_in() ) {
            return new \WP_Error( 'rest_not_logged_in', __( 'You are not currently logged in.', 'wedocs' ), [ 'status' => 401 ] );
        }

        if ( ! in_array( $doc->get_status(), [ 'publish', 'private' ], true ) || ! $this->access->can_read( $doc_id ) ) {
            return new \WP_Error( 'rest_doc_invalid_status', __( 'You cannot give feedback on this doc.', 'wedocs' ), [ 'status' => 403 ] );
        }

        return true;
    }

    /**
     * Get the votes on a doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $doc_id Post ID. The caller has asked allowed().
     *
     * @return array{yes: int, no: int}
     */
    public function counts( int $doc_id ): array {
        return $this->feedback->counts( $doc_id );
    }

    /**
     * Count the vote of the current reader, once per doc.
     *
     * Votes of different readers at the same moment are all counted. Two
     * requests of one reader at the same moment can both pass the check for an
     * earlier vote, as they always could.
     *
     * @since WEDOCS_SINCE
     *
     * @param int    $doc_id Post ID. The caller has asked allowed().
     * @param string $vote   `yes` or `no`.
     *
     * @return array{vote: string, yes_votes: int, no_votes: int, message: string}|\WP_Error
     */
    public function vote( int $doc_id, string $vote ) {
        $refused = $this->limiter->hit( 'doc_vote', self::VOTES_PER_HOUR, HOUR_IN_SECONDS );

        if ( $refused ) {
            return $refused;
        }

        $user_id = get_current_user_id();
        $ip      = wedocs_get_client_ip();

        if ( $this->feedback->has_voted( $doc_id, $user_id, $ip ) ) {
            return new \WP_Error( 'rest_doc_invalid_helpful_update', __( 'Sorry, we have already recorded your feedback!', 'wedocs' ), [ 'status' => 409 ] );
        }

        if ( ! $this->feedback->add_vote( $doc_id, $vote ) ) {
            return $this->not_saved();
        }

        $this->feedback->remember_vote( $doc_id, $vote, $user_id, $ip );

        $counts = $this->feedback->counts( $doc_id );

        /**
         * Fires when the vote of a reader was counted.
         *
         * @since 2.1.0
         *
         * @param int    $doc_id  Post ID.
         * @param string $vote    `yes` or `no`.
         * @param int    $user_id User ID, 0 for a visitor.
         * @param string $ip      Address of the reader, '' when it is unknown.
         */
        do_action( 'wedocs_helpful_feedback_voted', $doc_id, $vote, $user_id, $ip );

        return [
            'vote'      => $vote,
            'yes_votes' => $counts['yes'],
            'no_votes'  => $counts['no'],
            'message'   => __( 'Thank you for your feedback!', 'wedocs' ),
        ];
    }

    /**
     * Keep what a reader found missing in a doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param int    $doc_id Post ID. The caller has asked allowed().
     * @param string $text   Comment.
     *
     * @return true|\WP_Error
     */
    public function comment( int $doc_id, string $text ) {
        // Cut, not refused: the form thanks the reader without waiting for the answer.
        $text = mb_substr( sanitize_textarea_field( $text ), 0, self::COMMENT_LENGTH );

        if ( '' === $text ) {
            return new \WP_Error( 'wedocs_feedback_required', __( 'Please write your feedback first.', 'wedocs' ), [ 'status' => 400 ] );
        }

        $refused = $this->limiter->hit( 'helpful_feedback', self::COMMENTS_PER_HOUR, HOUR_IN_SECONDS );

        if ( $refused ) {
            return $refused;
        }

        return $this->feedback->add_comment( $doc_id, $text, wedocs_get_client_ip() ) ? true : $this->not_saved();
    }

    /**
     * Get the ten docs with the most "yes" votes left after taking off the "no" votes.
     *
     * @since WEDOCS_SINCE
     *
     * @return int[]|\WP_Error Post IDs, the most helpful first.
     */
    public function most_helpful() {
        $refused = $this->limiter->hit( 'most_helpful', self::READS_PER_MINUTE, MINUTE_IN_SECONDS );

        if ( $refused ) {
            return $refused;
        }

        $scores = [];

        foreach ( $this->feedback->all_counts() as $doc_id => $counts ) {
            if ( ! $counts['vendor'] && $this->visibility->is_visible( $doc_id ) ) {
                $scores[ $doc_id ] = $counts['yes'] - $counts['no'];
            }
        }

        arsort( $scores );

        return array_slice( array_keys( $scores ), 0, 10 );
    }

    /**
     * The error for feedback the database did not take.
     *
     * @since WEDOCS_SINCE
     *
     * @return \WP_Error
     */
    private function not_saved(): \WP_Error {
        return new \WP_Error( 'wedocs_feedback_not_saved', __( 'Your feedback could not be saved. Please try again.', 'wedocs' ), [ 'status' => 500 ] );
    }
}
