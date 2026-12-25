<?php

namespace WeDevs\WeDocs\REST;

use WeDevs\WeDocs\Services\Ai\Summary;

/**
 * The AI summary of a doc: `wedocs/v1/ai/summaries/{doc id}`.
 *
 * Reading and generating are open to visitors, for the AI Summary block. A doc
 * the caller may not read is answered like one that does not exist.
 *
 * @since WEDOCS_SINCE
 */
class AiSummaryController extends RestController {

    /**
     * Route base.
     *
     * @var string
     */
    protected $rest_base = 'ai/summaries';

    /**
     * Summaries.
     *
     * @var Summary
     */
    private $summary;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param Summary $summary Summaries.
     */
    public function __construct( Summary $summary ) {
        $this->summary = $summary;
    }

    /**
     * Register the routes.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_routes() {
        $item = '/' . $this->rest_base . '/(?P<id>-?\d+)';

        register_rest_route( $this->namespace, $item, [
            'args' => [ 'id' => $this->id_arg() ],
            [
                'methods'             => \WP_REST_Server::READABLE,
                'callback'            => [ $this, 'get_item' ],
                'permission_callback' => [ $this, 'get_item_permissions_check' ],
            ],
            [
                'methods'             => \WP_REST_Server::EDITABLE,
                'callback'            => [ $this, 'update_item' ],
                'permission_callback' => [ $this, 'update_item_permissions_check' ],
                'args'                => [
                    'summary' => [
                        'required'  => true,
                        'type'      => 'string',
                        'maxLength' => self::TEXT_BYTES,
                    ],
                ],
            ],
            [
                'methods'             => \WP_REST_Server::DELETABLE,
                'callback'            => [ $this, 'delete_item' ],
                'permission_callback' => [ $this, 'delete_item_permissions_check' ],
            ],
        ] );

        register_rest_route( $this->namespace, $item . '/generate', [
            'args' => [ 'id' => $this->id_arg() ],
            [
                'methods'             => \WP_REST_Server::CREATABLE,
                'callback'            => [ $this, 'generate_item' ],
                'permission_callback' => [ $this, 'get_item_permissions_check' ],
            ],
        ] );
    }

    /**
     * Who may read the summary of a doc, or have one made: whoever may read the doc.
     *
     * Summary::generate() limits how often a reader starts a paid request.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return bool|\WP_Error
     */
    public function get_item_permissions_check( $request ) {
        return $this->summary->can_read( $request['id'] ) ? true : $this->no_doc();
    }

    /**
     * Who may save the summary of a doc: whoever may edit the doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return bool|\WP_Error
     */
    public function update_item_permissions_check( $request ) {
        return $this->summary->is_doc( $request['id'] ) ? $this->permission_cap( 'edit_post', $request['id'] ) : $this->no_doc();
    }

    /**
     * Who may delete the summary of a doc: whoever may edit the doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return bool|\WP_Error
     */
    public function delete_item_permissions_check( $request ) {
        return $this->update_item_permissions_check( $request );
    }

    /**
     * Get the summary of a doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response
     */
    public function get_item( $request ) {
        return $this->respond( $this->summary->get( $request['id'] ) );
    }

    /**
     * Save the summary of a doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response|\WP_Error
     */
    public function update_item( $request ) {
        return $this->respond( $this->summary->save( $request['id'], $request['summary'] ) );
    }

    /**
     * Delete the summary of a doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response
     */
    public function delete_item( $request ) {
        $this->summary->delete( $request['id'] );

        return $this->respond( '' );
    }

    /**
     * Have the summary of a doc made.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response|\WP_Error
     */
    public function generate_item( $request ) {
        return $this->respond( $this->summary->generate( $request['id'] ) );
    }

    /**
     * Answer with a summary.
     *
     * @since WEDOCS_SINCE
     *
     * @param string|\WP_Error $summary Summary.
     *
     * @return \WP_REST_Response|\WP_Error
     */
    private function respond( $summary ) {
        return is_wp_error( $summary ) ? $summary : new \WP_REST_Response(
            [
                'summary' => $summary,
                'exists'  => '' !== $summary,
            ]
        );
    }

    /**
     * The error for an ID that is no doc the caller may know of.
     *
     * @since WEDOCS_SINCE
     *
     * @return \WP_Error
     */
    private function no_doc(): \WP_Error {
        return new \WP_Error( 'rest_doc_invalid_id', __( 'Invalid doc ID.', 'wedocs' ), [ 'status' => 404 ] );
    }
}
