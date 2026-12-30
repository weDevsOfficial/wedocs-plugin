<?php

namespace WeDevs\WeDocs\Services;

use WeDevs\WeDocs\Stores\FeedbackStore;
use WeDevs\WeDocs\Stores\WidgetStore;

/**
 * Mails that readers send to the owner of the docs.
 *
 * The recipient always comes from what the site has saved, never from the
 * request, and what a reader writes cannot add a header: every value of a
 * header is cut to one line here, whatever the caller did.
 *
 * @since WEDOCS_SINCE
 */
class FeedbackMail {

    /**
     * Mails one address may send in an hour with each form.
     *
     * @var int
     */
    const MAILS_PER_HOUR = 5;

    /**
     * Feedback store.
     *
     * @var FeedbackStore
     */
    private $feedback;

    /**
     * Widget store.
     *
     * @var WidgetStore
     */
    private $widgets;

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
     * @param FeedbackStore $feedback Feedback store.
     * @param WidgetStore   $widgets  Widget store.
     * @param RateLimiter   $limiter  Rate limiter.
     */
    public function __construct( FeedbackStore $feedback, WidgetStore $widgets, RateLimiter $limiter ) {
        $this->feedback = $feedback;
        $this->widgets  = $widgets;
        $this->limiter  = $limiter;
    }

    /**
     * Mail feedback on a doc.
     *
     * A user is known by the address of their account, a visitor by the one they give.
     *
     * @since WEDOCS_SINCE
     *
     * @param int    $doc_id  Post the form was on, 0 for none.
     * @param string $name    Name, '' for the one of the user.
     * @param string $email   Address of a visitor.
     * @param string $subject Subject.
     * @param string $message Message.
     *
     * @return true|\WP_Error
     */
    public function send( int $doc_id, string $name, string $email, string $subject, string $message ) {
        $user    = wp_get_current_user();
        $name    = sanitize_text_field( '' === $name ? $user->display_name : $name );
        $email   = $user->exists() ? $user->user_email : $email;
        $subject = sanitize_text_field( $subject );
        $message = sanitize_textarea_field( $message );

        if ( ! $user->exists() && ! is_email( $email ) ) {
            return $this->invalid( 'rest_doc_invalid_email', __( 'Please enter a valid email address.', 'wedocs' ) );
        }

        if ( '' === $subject ) {
            return $this->invalid( 'wedocs_subject_required', __( 'Please provide a subject line.', 'wedocs' ) );
        }

        if ( '' === $message ) {
            return $this->invalid( 'wedocs_message_required', __( 'Please provide the message details.', 'wedocs' ) );
        }

        $refused = $this->limiter->hit( 'doc_feedback', self::MAILS_PER_HOUR, HOUR_IN_SECONDS );

        if ( $refused ) {
            return $refused;
        }

        return $this->mail_feedback( $doc_id, $name, $email, $subject, $message );
    }

    /**
     * Mail feedback on a doc that was checked before.
     *
     * @since WEDOCS_SINCE
     *
     * @param int    $doc_id  Post the form was on, 0 for none.
     * @param string $name    Name, in one line.
     * @param string $email   Address, in one line.
     * @param string $subject Subject.
     * @param string $message Message.
     *
     * @return true|\WP_Error
     */
    public function mail_feedback( int $doc_id, string $name, string $email, string $subject, string $message ) {
        $document = $doc_id ? get_post( $doc_id ) : null;
        // The address WordPress itself sends from. SERVER_NAME can be the caller's to choose.
        $wp_email = 'wordpress@' . preg_replace( '#^www\.#', '', strtolower( (string) wp_parse_url( network_home_url(), PHP_URL_HOST ) ) );
        $blogname = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );

        /* translators: 1: site name, 2: subject. */
        $subject = sprintf( __( '[%1$s] New Doc Feedback: "%2$s"', 'wedocs' ), $blogname, $subject );

        /* translators: %s: doc title. */
        $body = sprintf( __( 'New feedback on your doc "%s"', 'wedocs' ), apply_filters( 'wedocs_translate_text', $document ? $document->post_title : '' ) ) . "\r\n";
        /* translators: 1: name of the sender, 2: IP address of the sender. */
        $body .= sprintf( __( 'Author: %1$s (IP: %2$s)', 'wedocs' ), $name, wedocs_get_client_ip() ) . "\r\n";
        /* translators: %s: email address of the sender. */
        $body .= sprintf( __( 'Email: %s', 'wedocs' ), $email ) . "\r\n";
        /* translators: %s: message. */
        $body .= sprintf( __( 'Feedback: %s', 'wedocs' ), "\r\n" . $message ) . "\r\n\r\n";
        /* translators: %s: URL of the doc. */
        $body .= sprintf( __( 'Doc Permalink: %s', 'wedocs' ), $document ? get_permalink( $document ) : '' ) . "\r\n";
        /* translators: %s: URL of the edit screen of the doc. */
        $body .= sprintf( __( 'Edit Doc: %s', 'wedocs' ), admin_url( 'post.php?action=edit&post=' . $doc_id ) ) . "\r\n";

        $headers = "From: $name <$wp_email>\n"
            . 'Content-Type: text/plain; charset ="' . get_bloginfo( 'charset' ) . "\"\n"
            . "Reply-To: $email <$email>\n";

        // phpcs:disable WordPress.Security.NonceVerification.Missing -- The callbacks have always got the raw form.
        $to      = apply_filters( 'wedocs_email_feedback_to', $this->feedback->mail_recipient(), $doc_id, $document );
        $subject = apply_filters( 'wedocs_email_feedback_subject', $subject, $doc_id, $document, $_POST );
        $body    = apply_filters( 'wedocs_email_feedback_body', $body, $doc_id, $document, $_POST );
        $headers = apply_filters( 'wedocs_email_feedback_headers', $headers, $doc_id, $document, $_POST );
        // phpcs:enable

        return $this->mail( $to, wp_specialchars_decode( $subject ), $body, $headers );
    }

    /**
     * Mail the "Need More Help" form of an Elementor widget.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $form {
     *     What was sent.
     *
     *     @type string $widget_id         Elementor element ID.
     *     @type int    $post_id           Post the widget is on, 0 for none.
     *     @type string $name              Name.
     *     @type string $email             Address.
     *     @type string $subject           Subject.
     *     @type string $message           Message.
     *     @type string $page_url          URL of the page.
     *     @type string $page_title        Title of the page.
     *     @type bool   $save_to_elementor Whether the widget files its mails in Elementor Pro.
     * }
     *
     * @return true|\WP_Error
     */
    public function send_help( array $form ) {
        $fields = [
            'name'    => sanitize_text_field( $form['name'] ),
            'email'   => sanitize_email( $form['email'] ),
            'subject' => sanitize_text_field( $form['subject'] ),
            'message' => sanitize_textarea_field( $form['message'] ),
        ];
        $source = [
            'widget_id'  => $form['widget_id'],
            'post_id'    => $form['post_id'],
            'page_url'   => esc_url_raw( $form['page_url'] ),
            'page_title' => sanitize_text_field( $form['page_title'] ),
        ];

        if ( '' === $fields['message'] ) {
            return $this->invalid( 'wedocs_message_required', __( 'Message is required.', 'wedocs' ) );
        }

        $refused = $this->limiter->hit( 'need_help', self::MAILS_PER_HOUR, HOUR_IN_SECONDS );

        if ( $refused ) {
            return $refused;
        }

        /* translators: %s: title of the page the request was sent from. */
        $subject = '' === $fields['subject'] ? sprintf( __( '[weDocs] Support request from %s', 'wedocs' ), $source['page_title'] ) : $fields['subject'];
        $missing = __( 'Not provided', 'wedocs' );

        /* translators: %s: submitted name. */
        $body = sprintf( __( "Name: %s\n", 'wedocs' ), $fields['name'] ? $fields['name'] : $missing );
        /* translators: %s: submitted email address. */
        $body .= sprintf( __( "Email: %s\n", 'wedocs' ), $fields['email'] ? $fields['email'] : $missing );
        /* translators: 1: page title, 2: page URL. */
        $body .= sprintf( __( "Page: %1\$s (%2\$s)\n\n", 'wedocs' ), $source['page_title'], $source['page_url'] );
        /* translators: %s: submitted message body. */
        $body .= sprintf( __( "Message:\n%s", 'wedocs' ), $fields['message'] );

        $headers = [ 'Content-Type: text/plain; charset=UTF-8' ];

        if ( is_email( $fields['email'] ) ) {
            // wp_mail() reads a comma as the start of another address.
            $name      = trim( preg_replace( '/[,\s]+/', ' ', $fields['name'] ) );
            $headers[] = 'Reply-To: ' . ( $name ? "$name <{$fields['email']}>" : $fields['email'] );
        }

        $sent = $this->mail( $this->help_recipient( $source['widget_id'], $source['post_id'] ), $subject, $body, $headers );

        // Also when the mail failed: then this is the only place that has it.
        if ( $form['save_to_elementor'] ) {
            $this->widgets->add_submission( $source, $fields, wedocs_get_client_ip() );
        }

        return $sent;
    }

    /**
     * Get the address a "Need More Help" widget mails to.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $widget_id Elementor element ID.
     * @param int    $post_id   Post the widget is on.
     *
     * @return string The one saved in the widget, the administrator's when it has none.
     */
    private function help_recipient( string $widget_id, int $post_id ): string {
        $saved = $this->widgets->settings( $widget_id, $post_id )['recipient_email'] ?? '';

        /**
         * Filters the address a "Need More Help" widget mails to.
         *
         * @param string $recipient Address saved in the widget.
         * @param string $widget_id Elementor element ID.
         * @param int    $post_id   Post the widget is on.
         */
        $recipient = apply_filters( 'wedocs_need_help_recipient', sanitize_email( (string) $saved ), $widget_id, $post_id );

        return is_email( $recipient ) ? $recipient : get_bloginfo( 'admin_email' );
    }

    /**
     * Send a mail.
     *
     * @since WEDOCS_SINCE
     *
     * @param string|string[] $to      Recipient.
     * @param string          $subject Subject.
     * @param string          $body    Text.
     * @param string|string[] $headers Headers.
     *
     * @return true|\WP_Error
     */
    private function mail( $to, string $subject, string $body, $headers ) {
        return wp_mail( $to, $subject, $body, $headers )
            ? true
            : new \WP_Error( 'wedocs_mail_failed', __( 'Your message could not be sent. Please try again later.', 'wedocs' ), [ 'status' => 500 ] );
    }

    /**
     * The error for a field that is missing or wrong.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $code    Error code.
     * @param string $message Message.
     *
     * @return \WP_Error
     */
    private function invalid( string $code, string $message ): \WP_Error {
        return new \WP_Error( $code, $message, [ 'status' => 400 ] );
    }
}
