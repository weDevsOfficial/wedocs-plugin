<?php

namespace WeDevs\WeDocs\REST;

use WeDevs\WeDocs\Models\Faq;
use WeDevs\WeDocs\Models\FaqGroup;
use WeDevs\WeDocs\Services\Faqs;

/**
 * FAQ groups for the admin app: `wedocs/v1/faq-groups`.
 *
 * @since WEDOCS_SINCE
 */
class FaqGroupsController extends RestController {

    /**
     * Route base.
     *
     * @var string
     */
    protected $rest_base = 'faq-groups';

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
        $item = $base . '/(?P<id>-?\d+)';

        register_rest_route( $this->namespace, $base, [
            [
                'methods'             => \WP_REST_Server::READABLE,
                'callback'            => [ $this, 'get_items' ],
                'permission_callback' => [ $this, 'manage_permissions_check' ],
                'args'                => array_intersect_key( $this->get_collection_params(), array_flip( [ 'page', 'per_page' ] ) ),
            ],
            [
                'methods'             => \WP_REST_Server::CREATABLE,
                'callback'            => [ $this, 'create_item' ],
                'permission_callback' => [ $this, 'manage_permissions_check' ],
                'args'                => $this->field_args( true ),
            ],
        ] );

        register_rest_route( $this->namespace, $base . '/order', [
            [
                'methods'             => \WP_REST_Server::CREATABLE,
                'callback'            => [ $this, 'reorder_items' ],
                'permission_callback' => [ $this, 'manage_permissions_check' ],
                'args'                => [ 'ids' => $this->ids_arg() ],
            ],
        ] );

        register_rest_route( $this->namespace, $item, [
            'args' => [ 'id' => $this->id_arg() ],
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

        register_rest_route( $this->namespace, $item . '/duplicate', [
            'args' => [ 'id' => $this->id_arg() ],
            [
                'methods'             => \WP_REST_Server::CREATABLE,
                'callback'            => [ $this, 'duplicate_item' ],
                'permission_callback' => [ $this, 'duplicate_item_permissions_check' ],
            ],
        ] );
    }

    /**
     * Arguments for the values of a group.
     *
     * @since WEDOCS_SINCE
     *
     * @param bool $creating Whether they are for a new group.
     *
     * @return array
     */
    private function field_args( bool $creating = false ): array {
        return [
            'name'   => [
                'type'      => 'string',
                'required'  => $creating,
                'maxLength' => Faqs::NAME_LENGTH,
            ],
            'icon'   => [
                'description' => __( 'ID of a picture in the media library, 0 for none.', 'wedocs' ),
                'type'        => 'integer',
                'minimum'     => 0,
            ],
            'active' => [
                'description' => __( 'Whether readers see the group.', 'wedocs' ),
                'type'        => 'boolean',
            ],
        ];
    }

    /**
     * Who may list, create and order groups: whoever edits docs, as on the routes of WordPress.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return bool|\WP_Error
     */
    public function manage_permissions_check( $request ) {
        return $this->permission_cap( 'edit_docs' );
    }

    /**
     * Who may change a group.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return bool|\WP_Error
     */
    public function update_item_permissions_check( $request ) {
        return $this->group_permission( 'edit_term', (int) $request['id'] );
    }

    /**
     * Who may delete a group: whoever may delete it and each question in it.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return bool|\WP_Error
     */
    public function delete_item_permissions_check( $request ) {
        $allowed = $this->group_permission( 'delete_term', (int) $request['id'] );

        return true === $allowed ? $this->questions_permission( 'delete_post', (int) $request['id'] ) : $allowed;
    }

    /**
     * Who may copy a group: whoever may read each question in the editor and publish the copies.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return bool|\WP_Error
     */
    public function duplicate_item_permissions_check( $request ) {
        $allowed = $this->group_permission( 'edit_term', (int) $request['id'] );

        if ( true === $allowed ) {
            $allowed = $this->permission_cap( get_post_type_object( Faq::POST_TYPE )->cap->publish_posts );
        }

        return true === $allowed ? $this->questions_permission( 'edit_post', (int) $request['id'] ) : $allowed;
    }

    /**
     * One page of the groups with the questions in them, for the board.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response
     */
    public function get_items( $request ) {
        $board = $this->faqs->board( $request['page'], $request['per_page'] );
        $rows  = [];

        foreach ( $board['items'] as $group ) {
            $rows[] = $this->row( $group, $board['questions'][ $group->get_id() ] );
        }

        return $this->paginated( $rows, $board['total'], $request['per_page'] );
    }

    /**
     * Create a group.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response|\WP_Error
     */
    public function create_item( $request ) {
        return $this->answer( $this->faqs->create_group( $this->fields( $request ) ), 201 );
    }

    /**
     * Change some values of a group.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response|\WP_Error
     */
    public function update_item( $request ) {
        return $this->answer( $this->faqs->update_group( $request['id'], $this->fields( $request ) ) );
    }

    /**
     * Delete a group and the questions in it for good.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response|\WP_Error `{ deleted, id }`
     */
    public function delete_item( $request ) {
        $deleted = $this->faqs->delete_group( $request['id'] );

        return is_wp_error( $deleted ) ? $deleted : rest_ensure_response(
            [
                'deleted' => true,
                'id'      => $request['id'],
            ]
        );
    }

    /**
     * Copy a group with the questions in it.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response|\WP_Error
     */
    public function duplicate_item( $request ) {
        return $this->answer( $this->faqs->duplicate_group( $request['id'] ), 201 );
    }

    /**
     * Put groups in the order of their IDs in the request.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response|\WP_Error `{ updated: ids }`
     */
    public function reorder_items( $request ) {
        $ids = $this->faqs->reorder_groups( $request['ids'] );

        return is_wp_error( $ids ) ? $ids : rest_ensure_response( [ 'updated' => $ids ] );
    }

    /**
     * Whether an ID is a group and the current user has a capability on it.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $cap Capability.
     * @param int    $id  Term ID.
     *
     * @return bool|\WP_Error
     */
    private function group_permission( string $cap, int $id ) {
        if ( ! $this->faqs->get_group( $id ) ) {
            return new \WP_Error( 'wedocs_faq_group_invalid_id', __( 'Invalid FAQ group ID.', 'wedocs' ), [ 'status' => 404 ] );
        }

        return $this->permission_cap( $cap, $id );
    }

    /**
     * Whether the current user has a capability on every question of a group.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $cap Capability.
     * @param int    $id  Term ID.
     *
     * @return bool|\WP_Error
     */
    private function questions_permission( string $cap, int $id ) {
        foreach ( $this->faqs->questions( $id ) as $faq ) {
            if ( ! current_user_can( $cap, $faq->get_id() ) ) {
                return new \WP_Error( 'wedocs_permission_failure', __( 'This group contains questions you may not change.', 'wedocs' ), [ 'status' => rest_authorization_required_code() ] );
            }
        }

        return true;
    }

    /**
     * The values of a request by the names a FaqGroup carries them under.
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
     * Answer with a group and its questions, or with the error a service gave instead.
     *
     * @since WEDOCS_SINCE
     *
     * @param FaqGroup|\WP_Error $group  Group.
     * @param int                $status HTTP status.
     *
     * @return \WP_REST_Response|\WP_Error
     */
    private function answer( $group, int $status = 200 ) {
        return is_wp_error( $group ) ? $group : new \WP_REST_Response( $this->row( $group, $this->faqs->shown_questions( $group->get_id() ) ), $status );
    }

    /**
     * A group as the admin app reads it.
     *
     * @since WEDOCS_SINCE
     *
     * @param FaqGroup $group     Group.
     * @param Faq[]    $questions Its questions.
     *
     * @return array
     */
    private function row( FaqGroup $group, array $questions ): array {
        return [
            'id'        => $group->get_id(),
            'name'      => $group->get_name(),
            'active'    => $group->is_active(),
            'icon'      => $group->get_icon(),
            'icon_url'  => $group->get_icon_url(),
            'questions' => array_map( [ $this, 'question_row' ], $questions ),
        ];
    }

    /**
     * A question on its card.
     *
     * @since WEDOCS_SINCE
     *
     * @param Faq $faq Question.
     *
     * @return array The texts are plain; the answer is only its first words.
     */
    private function question_row( Faq $faq ): array {
        $modified = $this->cast_date( $faq->get_modified_gmt() );
        // Without the space the last word of a paragraph runs into the next one.
        $answer = preg_replace( '#</(p|li|h[1-6]|div|td)>|<br\s*/?>#i', ' $0', $faq->get_answer() );

        return [
            'id'       => $faq->get_id(),
            'question' => html_entity_decode( $faq->get_question(), ENT_QUOTES, 'UTF-8' ),
            'excerpt'  => html_entity_decode( wp_trim_words( $answer, 30 ), ENT_QUOTES, 'UTF-8' ),
            'open'     => $faq->is_open(),
            'status'   => $faq->get_status(),
            'modified' => $modified ? $modified . 'Z' : null,
            'editable' => current_user_can( 'edit_post', $faq->get_id() ),
        ];
    }
}
