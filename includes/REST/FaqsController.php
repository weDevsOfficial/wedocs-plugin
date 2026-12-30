<?php

namespace WeDevs\WeDocs\REST;

use WeDevs\WeDocs\Models\Faq;
use WeDevs\WeDocs\Services\Faqs;

/**
 * FAQ questions for the admin app: `wedocs/v1/faqs`. Their list is in the groups.
 *
 * @since WEDOCS_SINCE
 */
class FaqsController extends RestController {

    /**
     * Route base.
     *
     * @var string
     */
    protected $rest_base = 'faqs';

    /**
     * FAQ.
     *
     * @var Faqs
     */
    private $faqs;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param Faqs $faqs FAQ.
     */
    public function __construct( Faqs $faqs ) {
        $this->faqs = $faqs;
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

        register_rest_route( $this->namespace, $base, [
            [
                'methods'             => \WP_REST_Server::CREATABLE,
                'callback'            => [ $this, 'create_item' ],
                'permission_callback' => [ $this, 'create_item_permissions_check' ],
                'args'                => $this->field_args( true ),
            ],
        ] );

        register_rest_route( $this->namespace, $base . '/order', [
            [
                'methods'             => \WP_REST_Server::CREATABLE,
                'callback'            => [ $this, 'reorder_items' ],
                'permission_callback' => [ $this, 'reorder_items_permissions_check' ],
                'args'                => [ 'ids' => $this->ids_arg() ],
            ],
        ] );

        register_rest_route( $this->namespace, $base . '/(?P<id>-?\d+)', [
            'args' => [ 'id' => $this->id_arg() ],
            [
                'methods'             => \WP_REST_Server::READABLE,
                'callback'            => [ $this, 'get_item' ],
                'permission_callback' => [ $this, 'update_item_permissions_check' ],
            ],
            [
                'methods'             => \WP_REST_Server::EDITABLE,
                'callback'            => [ $this, 'update_item' ],
                'permission_callback' => [ $this, 'update_item_permissions_check' ],
                'args'                => $this->field_args(),
            ],
            [
                'methods'             => \WP_REST_Server::DELETABLE,
                'callback'            => [ $this, 'delete_item' ],
                'permission_callback' => [ $this, 'delete_item_permissions_check' ],
            ],
        ] );
    }

    /**
     * Arguments for the values of a question.
     *
     * @since WEDOCS_SINCE
     *
     * @param bool $creating Whether they are for a new question.
     *
     * @return array
     */
    private function field_args( bool $creating = false ): array {
        return [
            'question' => [
                'type'     => 'string',
                'required' => $creating,
            ],
            'answer'   => [
                'description' => __( 'The answer as HTML. What a post may not hold is taken out.', 'wedocs' ),
                'type'        => 'string',
                'required'    => $creating,
            ],
            'groups'   => [
                'description' => __( 'IDs of the groups the question is in.', 'wedocs' ),
                'required'    => $creating,
            ] + $this->ids_arg(),
            'open'     => [
                'description' => __( 'Whether readers see the answer without a click.', 'wedocs' ),
                'type'        => 'boolean',
            ],
        ];
    }

    /**
     * Who may create a question. It is published at once.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return bool|\WP_Error
     */
    public function create_item_permissions_check( $request ) {
        $allowed = $this->permission_cap( 'edit_docs' );

        return true === $allowed ? $this->permission_cap( get_post_type_object( Faq::POST_TYPE )->cap->publish_posts ) : $allowed;
    }

    /**
     * Who may read a question in the editor and change it.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return bool|\WP_Error
     */
    public function update_item_permissions_check( $request ) {
        return $this->question_permission( 'edit_post', (int) $request['id'] );
    }

    /**
     * Who may delete a question.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return bool|\WP_Error
     */
    public function delete_item_permissions_check( $request ) {
        return $this->question_permission( 'delete_post', (int) $request['id'] );
    }

    /**
     * Who may order questions. Faqs::reorder() checks each of them.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return bool|\WP_Error
     */
    public function reorder_items_permissions_check( $request ) {
        return $this->permission_cap( 'edit_docs' );
    }

    /**
     * Get one question with its whole answer.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response
     */
    public function get_item( $request ) {
        return $this->answer( $this->faqs->get( $request['id'] ) );
    }

    /**
     * Create a question.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response|\WP_Error
     */
    public function create_item( $request ) {
        $invalid = $this->too_long( $request['question'] );

        return $invalid ? $invalid : $this->answer( $this->faqs->create( $this->fields( $request ) ), 201 );
    }

    /**
     * Change some values of a question.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response|\WP_Error
     */
    public function update_item( $request ) {
        $invalid = $this->too_long( (string) $request['question'] );

        return $invalid ? $invalid : $this->answer( $this->faqs->update( $request['id'], $this->fields( $request ) ) );
    }

    /**
     * Delete a question for good.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response|\WP_Error `{ deleted, id }`
     */
    public function delete_item( $request ) {
        $deleted = $this->faqs->delete( $request['id'] );

        return is_wp_error( $deleted ) ? $deleted : rest_ensure_response(
            [
                'deleted' => true,
                'id'      => $request['id'],
            ]
        );
    }

    /**
     * Put questions in the order of their IDs in the request.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response|\WP_Error `{ updated: ids }`
     */
    public function reorder_items( $request ) {
        $ids = $this->faqs->reorder( $request['ids'] );

        return is_wp_error( $ids ) ? $ids : rest_ensure_response( [ 'updated' => $ids ] );
    }

    /**
     * Whether an ID is a question and the current user has a capability on it.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $cap Capability.
     * @param int    $id  Post ID.
     *
     * @return bool|\WP_Error
     */
    private function question_permission( string $cap, int $id ) {
        if ( ! $this->faqs->get( $id ) ) {
            return new \WP_Error( 'wedocs_faq_invalid_id', __( 'Invalid FAQ ID.', 'wedocs' ), [ 'status' => 404 ] );
        }

        return $this->permission_cap( $cap, $id );
    }

    /**
     * The values of a request by the names a Faq carries them under.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return array
     */
    private function fields( $request ): array {
        return array_intersect_key( $request->get_params(), $this->field_args() );
    }

    /**
     * Answer with a question, or with the error a service gave instead.
     *
     * @since WEDOCS_SINCE
     *
     * @param Faq|\WP_Error $faq    Question.
     * @param int           $status HTTP status.
     *
     * @return \WP_REST_Response|\WP_Error
     */
    private function answer( $faq, int $status = 200 ) {
        return is_wp_error( $faq ) ? $faq : new \WP_REST_Response(
            [
                'id'       => $faq->get_id(),
                'question' => html_entity_decode( $faq->get_question(), ENT_QUOTES, 'UTF-8' ),
                'answer'   => $faq->get_answer(),
                'open'     => $faq->is_open(),
                'status'   => $faq->get_status(),
                'groups'   => $faq->get_groups(),
            ],
            $status
        );
    }
}
