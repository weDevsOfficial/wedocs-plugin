<?php

namespace WeDevs\WeDocs\Services\Ai;

use WeDevs\WeDocs\Models\Doc;
use WeDevs\WeDocs\Services\DocVisibility;
use WeDevs\WeDocs\Services\RateLimiter;
use WeDevs\WeDocs\Stores\AiSummaryStore;

/**
 * The AI summary of a doc.
 *
 * It is made from the whole text of the doc, so it is as secret as the doc.
 *
 * @since WEDOCS_SINCE
 */
class Summary {

    /**
     * Summaries one address may have generated in an hour, by readers who cannot edit the doc.
     *
     * @var int
     */
    const READER_SUMMARIES_PER_HOUR = 5;

    /**
     * Summary store.
     *
     * @var AiSummaryStore
     */
    private $store;

    /**
     * Visibility of docs.
     *
     * @var DocVisibility
     */
    private $visibility;

    /**
     * Client of the AI providers.
     *
     * @var Client
     */
    private $client;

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
     * @param AiSummaryStore $store      Summary store.
     * @param DocVisibility  $visibility Visibility of docs.
     * @param Client         $client     Client of the AI providers.
     * @param RateLimiter    $limiter    Rate limiter.
     */
    public function __construct( AiSummaryStore $store, DocVisibility $visibility, Client $client, RateLimiter $limiter ) {
        $this->store      = $store;
        $this->visibility = $visibility;
        $this->client     = $client;
        $this->limiter    = $limiter;
    }

    /**
     * Whether an ID is one of a doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $doc_id Post ID.
     *
     * @return bool
     */
    public function is_doc( int $doc_id ): bool {
        return Doc::POST_TYPE === get_post_type( $doc_id );
    }

    /**
     * Whether the current user may read a doc, and with it its summary.
     *
     * Published, unlocked and not below a doc that is hidden from them; or
     * editable by them.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $doc_id Post ID.
     *
     * @return bool
     */
    public function can_read( int $doc_id ): bool {
        if ( ! $this->is_doc( $doc_id ) || ! $this->visibility->is_visible( $doc_id ) ) {
            return false;
        }

        return current_user_can( 'edit_post', $doc_id ) || ( 'publish' === get_post_status( $doc_id ) && ! post_password_required( $doc_id ) );
    }

    /**
     * Get the summary of a doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $doc_id Post ID.
     *
     * @return string Empty when there is none.
     */
    public function get( int $doc_id ): string {
        return $this->store->find( $doc_id );
    }

    /**
     * Save a summary.
     *
     * @since WEDOCS_SINCE
     *
     * @param int    $doc_id  Post ID.
     * @param string $summary Summary. HTML of a post is kept.
     *
     * @return string|\WP_Error The summary as it is stored.
     */
    public function save( int $doc_id, string $summary ) {
        $summary = wp_kses_post( $summary );

        if ( ! $this->store->save( $doc_id, $summary ) ) {
            return new \WP_Error( 'wedocs_summary_not_saved', __( 'The summary could not be saved. Please try again.', 'wedocs' ), [ 'status' => 500 ] );
        }

        return $summary;
    }

    /**
     * Delete a summary.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $doc_id Post ID.
     *
     * @return void
     */
    public function delete( int $doc_id ): void {
        $this->store->delete( $doc_id );
    }

    /**
     * Let the AI provider summarize a doc, and keep the result.
     *
     * A reader who cannot edit the doc gets the stored summary while there is
     * one: their click must neither cost money again nor replace what an editor
     * wrote.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $doc_id Post ID.
     *
     * @return string|\WP_Error The summary.
     */
    public function generate( int $doc_id ) {
        if ( ! current_user_can( 'edit_post', $doc_id ) ) {
            $stored = $this->get( $doc_id );

            if ( '' !== $stored ) {
                return $stored;
            }

            // The bucket of the wp/v2/docs/{id}/ai-summary/generate route.
            $refused = $this->limiter->hit( 'ai_summary', self::READER_SUMMARIES_PER_HOUR, HOUR_IN_SECONDS );

            if ( $refused ) {
                return $refused;
            }
        }

        $source  = $this->store->source( $doc_id );
        $content = wp_strip_all_tags( $source['content'] );

        if ( '' === $content ) {
            return new \WP_Error( 'wedocs_empty_content', __( 'Cannot generate summary for empty content.', 'wedocs' ), [ 'status' => 400 ] );
        }

        $answer = $this->client->generate(
            [
                'text'        => sprintf(
                    /* translators: 1: title of a doc, 2: content of the doc. */
                    __( 'Please create a concise summary (2-3 sentences, maximum 150 words) of the following documentation article titled "%s":\n\n%s', 'wedocs' ), // phpcs:ignore WordPress.WP.I18n.UnorderedPlaceholdersText -- The text of the wp/v2 route, which has translations.
                    $source['title'],
                    $content
                ),
                'system'      => __( 'You are a technical documentation assistant. Create concise, accurate summaries that capture the key points of documentation articles. Keep summaries brief and to the point.', 'wedocs' ),
                'max_tokens'  => 500,
                'temperature' => 0.5,
                'images'      => [],
            ]
        );

        return is_wp_error( $answer ) ? $answer : $this->save( $doc_id, $answer['content'] );
    }
}
