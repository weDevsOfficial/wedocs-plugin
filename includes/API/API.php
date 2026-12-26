<?php

namespace WeDevs\WeDocs\API;

use WP_Error;
use WP_REST_Controller;
use WP_REST_Server;

/**
 * The route under `wp/v2/docs` that something other than the admin app calls.
 *
 * Everything else is in `wedocs/v1`, see WeDevs\WeDocs\REST. DELETE of a doc
 * stays, because the block editor calls it for "Move to trash" and the roles
 * have no delete_docs capability for the one of WordPress.
 */
class API extends WP_REST_Controller {

    /**
     * Post type
     *
     * @var string
     */
    protected $post_type = 'docs';

    /**
     * Namespace of the route.
     *
     * @var string
     */
    protected $namespace = 'wp/v2';

    /**
     * Base of the route.
     *
     * @var string
     */
    protected $rest_base = 'docs';

    /**
     * Register the routes for the objects of the controller.
     */
    public function register_routes() {
        register_rest_route( $this->namespace, '/' . $this->rest_base . '/(?P<id>[\d]+)/', [
            [
                'methods'             => WP_REST_Server::DELETABLE,
                'callback'            => array( $this, 'delete_item' ),
                'permission_callback' => array( $this, 'delete_item_permissions_check' ),
                'args'                => array(
                    'force' => array(
                        'default' => false,
                    ),
                ),
            ],
        ] );
    }

    /**
     * Get the post, if the ID is valid.
     *
     * @param int $id supplied ID
     *
     * @return WP_Post|WP_Error post object if ID is valid, WP_Error otherwise
     */
    protected function get_doc( $id ) {
        $error = new WP_Error( 'rest_doc_invalid_id', __( 'Invalid doc ID.', 'wedocs' ), [ 'status' => 404 ] );

        if ( (int) $id <= 0 ) {
            return $error;
        }

        $post = get_post( (int) $id );

        if ( empty( $post ) || empty( $post->ID ) || 'docs' !== $post->post_type ) {
            return $error;
        }

        return $post;
    }

    /**
     * Check permissions for the documentation delete.
     *
     * @since 2.0.0
     *
     * @param WP_REST_Request $request Current request.
     *
     * @return bool|WP_Error
     */
    public function delete_item_permissions_check( $request ) {
        $doc = $this->get_doc( $request->get_param( 'id' ) );
        if ( is_wp_error( $doc ) ) {
            return $doc;
        }

        // weDocs gates doc deletion on edit caps (no delete_*_docs caps are granted), checked per doc here.
        if ( ! current_user_can( 'edit_post', $doc->ID ) ) {
            return new WP_Error( 'wedocs_permission_failure', __( 'You cannot delete the documentation resource.', 'wedocs' ), [ 'status' => rest_authorization_required_code() ] );
        }

        // DocTrash moves everything under the doc to Trash with it, so the user
        // must be able to edit each of those too (e.g. Pro's admin-only articles).
        foreach ( wedocs_get_doc_descendant_ids( $doc->ID ) as $child_id ) {
            if ( (int) $child_id !== (int) $doc->ID && ! current_user_can( 'edit_post', $child_id ) ) {
                return new WP_Error( 'wedocs_permission_failure', __( 'This documentation contains articles you cannot delete.', 'wedocs' ), [ 'status' => rest_authorization_required_code() ] );
            }
        }

        return true;
    }

    /**
     * Delete a single documentation.
     *
     * @since 2.0.0
     *
     * @param WP_REST_Request $request Current request.
     *
     * @return WP_REST_Response|WP_Error
     */
    public function delete_item( $request ) {
        $doc_id = absint( $request->get_param( 'id' ) );
        $doc    = get_post( $doc_id );

        if ( ! $doc ) {
            return new WP_Error( 'rest_invalid_documentation', __( 'Invalid Documentation.', 'wedocs' ) );
        }

        // DocTrash moves the sections and articles below to Trash with it.
        $deleted_doc = wp_trash_post( $doc_id );

        // force=true deletes for good, as the REST contract says. Going through
        // Trash first lets DocTrash take the descendants along.
        if ( $deleted_doc && rest_sanitize_boolean( $request->get_param( 'force' ) ) ) {
            $deleted_doc = wp_delete_post( $doc_id, true );
        }

        return rest_ensure_response( $deleted_doc );
    }
}
