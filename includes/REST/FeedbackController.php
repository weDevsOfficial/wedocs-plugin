<?php

namespace WeDevs\WeDocs\REST;

use WeDevs\WeDocs\Services\FeedbackMail;
use WeDevs\WeDocs\Services\Voting;

/**
 * Votes and mails from readers: `wedocs/v1/feedback`.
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
