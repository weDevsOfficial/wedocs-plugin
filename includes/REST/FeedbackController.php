<?php

namespace WeDevs\WeDocs\REST;

use WeDevs\WeDocs\Services\FeedbackMail;
use WeDevs\WeDocs\Services\Voting;

/**
 * Votes, comments and mails from readers: `wedocs/v1/feedback`.
 *
 * Open to visitors, because readers need no account. Each route checks its
 * input and is limited per address.
 *
 * The routes on a doc ask for no nonce, although the ajax actions they replace
 * did. WordPress gives every visitor of a site the same nonce and prints it in
 * the page, so it kept nobody out, and it broke the buttons on a page that was
 * cached for longer than the nonce lives. A user is known only by the REST
 * nonce, as in every route of WordPress: without it the request counts as a
 * visitor's, so another site cannot vote or write in the name of a user.
 *
 * @since WEDOCS_SINCE
 */
class FeedbackController extends RestController {

    /**
     * Route base.
     *
     * @var string
     */
    protected $rest_base = 'feedback';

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
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param Voting       $voting Voting.
     * @param FeedbackMail $mail   Feedback mail.
     */
    public function __construct( Voting $voting, FeedbackMail $mail ) {
        $this->voting = $voting;
        $this->mail   = $mail;
    }

    /**
     * Register the routes.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_routes() {
        $base = '/' . $this->rest_base;
        $item = $base . '/(?P<id>-?\d+)';

        register_rest_route( $this->namespace, $base . '/most-helpful', [
            [
                'methods'             => \WP_REST_Server::READABLE,
                'callback'            => [ $this, 'get_most_helpful' ],
                'permission_callback' => [ $this, 'get_most_helpful_permissions_check' ],
            ],
        ] );

        register_rest_route( $this->namespace, $item . '/vote', [
            'args' => [ 'id' => $this->id_arg() ],
            [
                'methods'             => \WP_REST_Server::CREATABLE,
                'callback'            => [ $this, 'vote' ],
                'permission_callback' => [ $this, 'doc_permissions_check' ],
                'args'                => [
                    'vote' => [
                        'required' => true,
                        'type'     => 'string',
                        'enum'     => [ 'yes', 'no' ],
                    ],
                ],
            ],
        ] );

        register_rest_route( $this->namespace, $item . '/comment', [
            'args' => [ 'id' => $this->id_arg() ],
            [
                'methods'             => \WP_REST_Server::CREATABLE,
                'callback'            => [ $this, 'comment' ],
                'permission_callback' => [ $this, 'doc_permissions_check' ],
                'args'                => [
                    'feedback' => $this->text_arg( self::TEXT_BYTES, true ),
                ],
            ],
        ] );

        register_rest_route( $this->namespace, $item . '/mail', [
            'args' => [ 'id' => $this->id_arg() ],
            [
                'methods'             => \WP_REST_Server::CREATABLE,
                'callback'            => [ $this, 'send_mail' ],
                'permission_callback' => [ $this, 'doc_permissions_check' ],
                'args'                => [
                    'name'    => $this->text_arg( 200 ),
                    'email'   => [
                        'description' => __( 'Address of a visitor. A user is known by the one of their account.', 'wedocs' ),
                        'type'        => 'string',
                        'format'      => 'email',
                    ],
                    'subject' => $this->text_arg( 200, true ),
                    'message' => $this->text_arg( self::TEXT_BYTES, true ),
                ],
            ],
        ] );

        register_rest_route( $this->namespace, $base . '/help', [
            [
                'methods'             => \WP_REST_Server::CREATABLE,
                'callback'            => [ $this, 'send_help' ],
                'permission_callback' => [ $this, 'send_help_permissions_check' ],
                'args'                => [
                    'widget_id'         => $this->text_arg( 100, true ),
                    'nonce'             => $this->text_arg( 100, true ),
                    'post_id'           => [
                        'type'    => 'integer',
                        'default' => 0,
                        'minimum' => 0,
                    ],
                    'name'              => $this->text_arg( 200 ),
                    'email'             => $this->text_arg( 200 ),
                    'subject'           => $this->text_arg( 200 ),
                    'message'           => $this->text_arg( self::TEXT_BYTES, true ),
                    'page_url'          => $this->text_arg( self::TEXT_BYTES ),
                    'page_title'        => $this->text_arg( self::TEXT_BYTES ),
                    'save_to_elementor' => [
                        'type'    => 'boolean',
                        'default' => false,
                    ],
                ],
            ],
        ] );
    }

    /**
     * Argument for a text.
     *
     * @since WEDOCS_SINCE
     *
     * @param int  $max_length Most characters it may have.
     * @param bool $required   Whether it must be sent.
     *
     * @return array
     */
    private function text_arg( int $max_length, bool $required = false ): array {
        $arg = [
            'type'      => 'string',
            'maxLength' => $max_length,
        ];

        return $arg + ( $required ? [ 'required' => true ] : [ 'default' => '' ] );
    }

    /**
     * Who may read which docs are the most helpful: everybody. The answer
     * holds the IDs of docs the caller may read, and nothing else.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return bool
     */
    public function get_most_helpful_permissions_check( $request ) {
        return true;
    }

    /**
     * Who may give feedback on a doc: whoever can read it.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return bool|\WP_Error
     */
    public function doc_permissions_check( $request ) {
        return $this->voting->allowed( $request['id'] );
    }

    /**
     * Who may send the "Need More Help" form: whoever has seen the widget.
     *
     * Its nonce is no secret, but only a site that uses the widget prints one,
     * so on every other site this route mails nobody.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return bool|\WP_Error
     */
    public function send_help_permissions_check( $request ) {
        if ( wp_verify_nonce( $request['nonce'], 'wedocs_need_help_' . $request['widget_id'] ) ) {
            return true;
        }

        return new \WP_Error( 'wedocs_invalid_nonce', __( 'Security check failed.', 'wedocs' ), [ 'status' => 403 ] );
    }

    /**
     * Get the IDs of the ten most helpful docs.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response|\WP_Error
     */
    public function get_most_helpful( $request ) {
        return rest_ensure_response( $this->voting->most_helpful() );
    }

    /**
     * Vote on a doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response|\WP_Error `{ vote, yes_votes, no_votes, message }`
     */
    public function vote( $request ) {
        return rest_ensure_response( $this->voting->vote( $request['id'], $request['vote'] ) );
    }

    /**
     * Say what is missing in a doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response|\WP_Error `{ success }`
     */
    public function comment( $request ) {
        return $this->answer( $this->voting->comment( $request['id'], $request['feedback'] ) );
    }

    /**
     * Mail feedback on a doc to its owner.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response|\WP_Error `{ success }`
     */
    public function send_mail( $request ) {
        if ( ! is_user_logged_in() && '' === trim( $request['name'] ) ) {
            return new \WP_Error( 'rest_doc_invalid_name', __( 'No name given', 'wedocs' ), [ 'status' => 400 ] );
        }

        return $this->answer( $this->mail->send( $request['id'], $request['name'], (string) $request['email'], $request['subject'], $request['message'] ) );
    }

    /**
     * Mail the "Need More Help" form of an Elementor widget.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response|\WP_Error `{ success }`
     */
    public function send_help( $request ) {
        return $this->answer( $this->mail->send_help( $request->get_params() ) );
    }

    /**
     * Answer that it worked, or with the error a service gave instead.
     *
     * @since WEDOCS_SINCE
     *
     * @param true|\WP_Error $result Result.
     *
     * @return \WP_REST_Response|\WP_Error
     */
    private function answer( $result ) {
        return is_wp_error( $result ) ? $result : rest_ensure_response( [ 'success' => true ] );
    }
}
