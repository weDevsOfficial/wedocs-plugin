<?php

namespace WeDevs\WeDocs;

use WeDevs\WeDocs\Framework\Contracts\Hookable;
use WeDevs\WeDocs\Services\DocAccess;
use WeDevs\WeDocs\Services\FeedbackMail;
use WeDevs\WeDocs\Services\Promotion;
use WeDevs\WeDocs\Services\Search;
use WeDevs\WeDocs\Services\Voting;

/**
 * The admin-ajax actions of the doc page, the blocks and the Elementor widgets.
 *
 * Each one checks its nonce, reads the request, and gives the answer of a
 * service in the shape its script expects. The rules are in the services, the
 * same ones as behind the routes of `wedocs/v1`.
 */
class Ajax implements Hookable {

    /**
     * Voting.
     *
     * @var Voting
     */
    private $voting;

    /**
     * Feedback mail.
     *
     * @var FeedbackMail
     */
    private $mail;

    /**
     * Search.
     *
     * @var Search
     */
    private $search;

    /**
     * Doc access.
     *
     * @var DocAccess
     */
    private $access;

    /**
     * Promotion.
     *
     * @var Promotion
     */
    private $promotion;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE Takes the services.
     *
     * @param Voting       $voting    Voting.
     * @param FeedbackMail $mail      Feedback mail.
     * @param Search       $search    Search.
     * @param DocAccess    $access    Doc access.
     * @param Promotion    $promotion Promotion.
     */
    public function __construct( Voting $voting, FeedbackMail $mail, Search $search, DocAccess $access, Promotion $promotion ) {
        $this->voting    = $voting;
        $this->mail      = $mail;
        $this->search    = $search;
        $this->access    = $access;
        $this->promotion = $promotion;
    }

    /**
     * Add the service's actions and filters.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_hooks(): void {
        // Get documentations stuff.
        add_action('wp_ajax_wedocs_get_docs', [$this, 'get_docs']);
        add_action('wp_ajax_nopriv_wedocs_get_docs', [$this, 'get_docs']);

        // Get vendor-only docs for vendor dashboard search.
        add_action('wp_ajax_wedocs_get_vendor_docs', [$this, 'get_vendor_docs']);

        // Handle weDocs rating stuff.
        add_action('wp_ajax_wedocs_rated', [$this, 'hide_wedocs_rating']);

        // Handle weDocs feedback stuff.
        add_action('wp_ajax_wedocs_ajax_feedback', [$this, 'handle_feedback']);
        add_action('wp_ajax_nopriv_wedocs_ajax_feedback', [$this, 'handle_feedback']);

        // Handle weDocs documentation contact stuff.
        add_action('wp_ajax_wedocs_contact_feedback', [$this, 'handle_contact']);
        add_action('wp_ajax_nopriv_wedocs_contact_feedback', [$this, 'handle_contact']);

        // Handle weDocs helpful feedback voting.
        add_action( 'wp_ajax_wedocs_helpful_feedback_vote', [ $this, 'handle_helpful_feedback_vote' ] );
        add_action( 'wp_ajax_nopriv_wedocs_helpful_feedback_vote', [ $this, 'handle_helpful_feedback_vote' ] );

        // Handle QuickSearch.
        add_action( 'wp_ajax_wedocs_quick_search', [ $this, 'quick_search' ] );
        add_action( 'wp_ajax_nopriv_wedocs_quick_search', [ $this, 'quick_search' ] );

        // Handle load more for DocsGrid widget
        add_action('wp_ajax_wedocs_load_more_docs', [$this, 'load_more_docs']);
        add_action('wp_ajax_nopriv_wedocs_load_more_docs', [$this, 'load_more_docs']);

        // Handle "Was This Helpful" votes
        add_action('wp_ajax_wedocs_helpful_vote', [$this, 'handle_helpful_vote']);
        add_action('wp_ajax_nopriv_wedocs_helpful_vote', [$this, 'handle_helpful_vote']);

        // Handle "Was This Helpful" feedback
        add_action('wp_ajax_wedocs_helpful_feedback', [$this, 'handle_helpful_feedback']);
        add_action('wp_ajax_nopriv_wedocs_helpful_feedback', [$this, 'handle_helpful_feedback']);

        // Handle "Need More Help" form submission
        add_action('wp_ajax_wedocs_need_help_submit', [$this, 'handle_need_help_submit']);
        add_action('wp_ajax_nopriv_wedocs_need_help_submit', [$this, 'handle_need_help_submit']);
    }

    /**
     * Get all docs.
     *
     * @return void
     */
    public function get_docs() {
        check_ajax_referer( 'wedocs-ajax' );

        $docs = $this->search->modal_docs();

        if ( is_wp_error( $docs ) ) {
            // With its status: the script asks again only after a request that failed.
            wp_send_json_error( $docs->get_error_message(), $docs->get_error_data()['status'] );
        }

        wp_send_json_success( $docs );
    }

    /**
     * Get vendor-only docs for vendor dashboard search.
     *
     * In the shape of get_docs(), so the search modal filters both the same way.
     *
     * @since 2.2.7
     *
     * @return void
     */
    public function get_vendor_docs() {
        check_ajax_referer( 'wedocs-ajax' );

        if ( ! $this->access->can_list_vendor_docs() ) {
            wp_send_json_error( __( 'Unauthorized access.', 'wedocs' ), 403 );
        }

        $this->send( $this->search->vendor_modal_docs() );
    }

    /**
     * Assume the user rated weDocs.
     *
     * @return void
     */
    public function hide_wedocs_rating() {
        check_ajax_referer( 'wedocs-admin-nonce' );

        if ( ! current_user_can( 'edit_docs' ) ) {
            wp_send_json_error( __( 'Unauthorized operation', 'wedocs' ), 403 );
        }

        $this->promotion->hide_rating();
        wp_send_json_success();
    }

    /**
     * Store feedback for an article.
     *
     * The script puts the answer on the page as it is, so it is HTML.
     *
     * @return void
     */
    public function handle_feedback() {
        check_ajax_referer( 'wedocs-ajax' );

        $votes  = [
            'positive' => 'yes',
            'negative' => 'no',
        ];
        $doc_id = $this->id( 'post_id' );
        $result = $this->voting->allowed( $doc_id );

        if ( $this->is_not_a_doc( $result ) ) {
            wp_send_json_error( __( 'Invalid post.', 'wedocs' ) );
        }

        if ( true === $result ) {
            $vote   = $votes[ $this->text( 'type' ) ] ?? '';
            $result = $vote ? $this->voting->vote( $doc_id, $vote ) : new \WP_Error( 'wedocs_invalid_vote', __( 'Invalid vote.', 'wedocs' ) );
        }

        $template = '<div class="wedocs-alert wedocs-alert-%s">%s</div>';

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( sprintf( $template, 'danger', esc_html( $result->get_error_message() ) ) );
        }

        wp_send_json_success( sprintf( $template, 'success', __( 'Thanks for your feedback!', 'wedocs' ) ) );
    }

    /**
     * Send email feedback.
     *
     * @return void
     */
    public function handle_contact() {
        check_ajax_referer( 'wedocs-ajax' );

        $doc_id = $this->id( 'doc_id' );
        // The form can also stand on a list of docs, with no doc to name, or on
        // a page of the site, which is fine as long as every visitor can open it.
        $on_page = 'docs' !== get_post_type( $doc_id ) && is_post_publicly_viewable( $doc_id );
        $result  = ! $doc_id || $on_page ? true : $this->voting->allowed( $doc_id );

        if ( true === $result ) {
            $result = $this->mail->send( $doc_id, $this->text( 'name' ), $this->text( 'email' ), $this->text( 'subject' ), $this->text( 'message' ) );
        }

        $this->send( true === $result ? __( 'Thanks for your feedback.', 'wedocs' ) : $result );
    }

    /**
     * Load more docs for DocsGrid widget AJAX pagination
     *
     * @since 2.1.12
     *
     * @return void
     */
    public function load_more_docs() {
        check_ajax_referer( 'wedocs_load_more', 'nonce' );

        $cards = $this->search->grid_cards( $this->text( 'widget_id' ), $this->id( 'post_id' ), max( 1, $this->id( 'page' ) ) );

        if ( is_wp_error( $cards ) ) {
            $this->refuse( $cards );
        }

        if ( '' === $cards['html'] ) {
            wp_send_json_error( [ 'message' => __( 'No more docs found.', 'wedocs' ) ] );
        }

        wp_send_json_success( $cards );
    }

    /**
     * Handle helpful feedback voting.
     *
     * @since 2.1.0
     *
     * @return void
     */
    public function handle_helpful_feedback_vote() {
        if ( ! wp_verify_nonce( $this->text( 'nonce' ), 'wedocs_helpful_feedback_nonce' ) ) {
            wp_send_json_error( [ 'message' => __( 'Security verification failed.', 'wedocs' ) ] );
        }

        // The block sends its own setting along. Left out, visitors may vote.
        if ( ! is_user_logged_in() && ! filter_var( wp_unslash( $_POST['allow_anonymous'] ?? true ), FILTER_VALIDATE_BOOLEAN ) ) {
            wp_send_json_error( [ 'message' => __( 'You must be logged in to vote.', 'wedocs' ) ] );
        }

        wp_send_json_success( $this->vote() );
    }

    /**
     * QuickSearch AJAX handler
     *
     * @since 2.2.0
     *
     * @return void
     */
    public function quick_search() {
        check_ajax_referer( 'wedocs-ajax' );

        // phpcs:disable WordPress.Security.NonceVerification.Missing -- checked above.
        $limit   = isset( $_POST['per_page'] ) ? min( 100, max( 1, $this->id( 'per_page' ) ) ) : 10;
        $results = $this->search->quick( $this->text( 'query' ), $limit, false, 'html' === $this->text( 'format' ) );

        if ( is_wp_error( $results ) || 'html' !== $this->text( 'format' ) ) {
            $this->send( $results );
        }

        $template = WEDOCS_PATH . '/assets/dist/blocks/QuickSearch/templates/search-results.php';

        if ( ! file_exists( $template ) ) {
            wp_send_json_error( __( 'Template not found.', 'wedocs' ) );
        }

        // The template reads these five, and escapes each where it prints it.
        $query             = sanitize_text_field( $this->text( 'query' ) );
        $modal_styles      = wp_unslash( $_POST['modal_styles'] ?? [] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $modal_styles      = is_string( $modal_styles ) ? json_decode( $modal_styles, true ) : $modal_styles;
        $modal_styles      = is_array( $modal_styles ) ? $modal_styles : [];
        $empty_message     = __( 'No results found. Try different keywords.', 'wedocs' );
        $result_image_type = isset( $_POST['result_image_type'] ) ? sanitize_text_field( $this->text( 'result_image_type' ) ) : 'icon';
        // phpcs:enable

        ob_start();
        include $template;

        wp_send_json_success(
            [
                'html'    => ob_get_clean(),
                'results' => $results,
                'query'   => $query,
            ]
        );
    }

    /**
     * Handle "Was This Helpful" vote.
     */
    public function handle_helpful_vote() {
        check_ajax_referer( 'wedocs_helpful_vote', 'nonce' );

        $counted = $this->vote();

        wp_send_json_success(
            [
                'yes' => $counted['yes_votes'],
                'no'  => $counted['no_votes'],
            ]
        );
    }

    /**
     * Handle "Was This Helpful" negative feedback text.
     */
    public function handle_helpful_feedback() {
        check_ajax_referer( 'wedocs_helpful_vote', 'nonce' );

        $doc_id = $this->id( 'post_id' );
        $result = $this->voting->allowed( $doc_id );

        if ( true === $result ) {
            $result = $this->voting->comment( $doc_id, $this->text( 'feedback' ) );
        }

        if ( is_wp_error( $result ) ) {
            $this->refuse( $result );
        }

        wp_send_json_success();
    }

    /**
     * Handle "Need More Help" contact form submission.
     */
    public function handle_need_help_submit() {
        $widget_id = sanitize_text_field( $this->text( 'widget_id' ) );

        if ( ! wp_verify_nonce( $this->text( 'nonce' ), 'wedocs_need_help_' . $widget_id ) ) {
            wp_send_json_error( [ 'message' => __( 'Security check failed.', 'wedocs' ) ] );
        }

        // No recipient: FeedbackMail reads it from the saved widget.
        $result = $this->mail->send_help(
            [
                'widget_id'         => $widget_id,
                'post_id'           => $this->id( 'post_id' ),
                'name'              => $this->text( 'name' ),
                'email'             => $this->text( 'email' ),
                'subject'           => $this->text( 'subject' ),
                'message'           => $this->text( 'message' ),
                'page_url'          => $this->text( 'page_url' ),
                'page_title'        => $this->text( 'page_title' ),
                'save_to_elementor' => 'yes' === $this->text( 'save_to_elementor' ),
            ]
        );

        if ( is_wp_error( $result ) ) {
            $this->refuse( $result );
        }

        wp_send_json_success();
    }

    /**
     * Count the vote of a "Was this helpful?" button, or end the request with the reason why not.
     *
     * @since WEDOCS_SINCE
     *
     * @return array What Voting::vote() gives.
     */
    private function vote(): array {
        $doc_id = $this->id( 'post_id' );
        $vote   = $this->text( 'vote' );

        if ( ! in_array( $vote, [ 'yes', 'no' ], true ) ) {
            wp_send_json_error( [ 'message' => __( 'Invalid vote.', 'wedocs' ) ] );
        }

        $result = $this->voting->allowed( $doc_id );

        if ( true === $result ) {
            $result = $this->voting->vote( $doc_id, $vote );
        }

        if ( is_wp_error( $result ) ) {
            $this->refuse( $result );
        }

        return $result;
    }

    /**
     * End the request with the data, or with the text of the error a service gave instead.
     *
     * @since WEDOCS_SINCE
     *
     * @param mixed $result Data or a WP_Error.
     *
     * @return void
     */
    private function send( $result ) {
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( $result->get_error_message() );
        }

        wp_send_json_success( $result );
    }

    /**
     * End the request with an error, for the scripts that read `message` from it.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_Error $error Error of a service.
     *
     * @return void
     */
    private function refuse( \WP_Error $error ) {
        $data = [ 'message' => $this->is_not_a_doc( $error ) ? __( 'Invalid post type.', 'wedocs' ) : $error->get_error_message() ];

        if ( 409 === ( $error->get_error_data()['status'] ?? 0 ) ) {
            $data = [ 'already_voted' => true ] + $data;
        }

        wp_send_json_error( $data );
    }

    /**
     * Whether a service refused because the post is not a doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param mixed $result Answer of the service.
     *
     * @return bool
     */
    private function is_not_a_doc( $result ): bool {
        return is_wp_error( $result ) && 'rest_doc_invalid_id' === $result->get_error_code();
    }

    /**
     * A field of the form as it was typed. The services sanitize it.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $name Name of the field.
     *
     * @return string Empty when it was not sent, or is a list.
     */
    private function text( string $name ): string {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each action checks its nonce first.
        $value = wp_unslash( $_POST[ $name ] ?? '' );

        return is_scalar( $value ) ? (string) $value : '';
    }

    /**
     * A number of the form.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $name Name of the field.
     *
     * @return int 0 when it was not sent.
     */
    private function id( string $name ): int {
        return (int) $this->text( $name );
    }
}
