<?php

namespace WeDevs\WeDocs\REST;

use WeDevs\WeDocs\Models\Doc;
use WeDevs\WeDocs\Services\DocTrash;

/**
 * The Trash of the docs for the admin app: `wedocs/v1/docs/trash`.
 *
 * A doc goes there with `DELETE wedocs/v1/docs/{id}`.
 *
 * @since WEDOCS_SINCE
 */
class DocTrashController extends RestController {

    /**
     * Route base.
     *
     * @var string
     */
    protected $rest_base = 'docs';

    /**
     * Doc trash.
     *
     * @var DocTrash
     */
    private $trash;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param DocTrash $trash Doc trash.
     */
    public function __construct( DocTrash $trash ) {
        $this->trash = $trash;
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
        $id   = '/(?P<id>-?\d+)';

        register_rest_route( $this->namespace, $base . '/trash', [
            [
                'methods'             => \WP_REST_Server::READABLE,
                'callback'            => [ $this, 'get_items' ],
                'permission_callback' => [ $this, 'get_items_permissions_check' ],
                'args'                => array_intersect_key( $this->get_collection_params(), array_flip( [ 'page', 'per_page' ] ) ),
            ],
            [
                'methods'             => \WP_REST_Server::DELETABLE,
                'callback'            => [ $this, 'delete_items' ],
                'permission_callback' => [ $this, 'get_items_permissions_check' ],
            ],
        ] );

        register_rest_route( $this->namespace, $base . '/trash' . $id, [
            'args' => [ 'id' => $this->id_arg() ],
            [
                'methods'             => \WP_REST_Server::DELETABLE,
                'callback'            => [ $this, 'delete_item' ],
                'permission_callback' => [ $this, 'item_permissions_check' ],
            ],
        ] );

        register_rest_route( $this->namespace, $base . $id . '/restore', [
            'args' => [ 'id' => $this->id_arg() ],
            [
                'methods'             => \WP_REST_Server::CREATABLE,
                'callback'            => [ $this, 'restore_item' ],
                'permission_callback' => [ $this, 'item_permissions_check' ],
            ],
        ] );
    }

    /**
     * Who may list the Trash and empty it. DocTrash leaves out what they may not edit.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return bool|\WP_Error
     */
    public function get_items_permissions_check( $request ) {
        return $this->permission_cap( 'edit_docs' );
    }

    /**
     * Who may restore a doc or delete it for good: whoever may edit it and
     * everything that went to Trash with it.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return bool|\WP_Error
     */
    public function item_permissions_check( $request ) {
        $docs = $this->trash->with_entries( (int) $request['id'] );

        if ( ! $docs ) {
            return new \WP_Error( 'rest_doc_invalid_id', __( 'Invalid doc ID.', 'wedocs' ), [ 'status' => 404 ] );
        }

        foreach ( $docs as $doc ) {
            $allowed = $this->permission_cap( 'edit_post', $doc->get_id() );

            if ( true !== $allowed ) {
                return $allowed;
            }
        }

        return true;
    }

    /**
     * List what was trashed by itself, the latest first. What went along with a doc is counted.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response
     */
    public function get_items( $request ) {
        $page = $this->trash->listing( $request['page'], $request['per_page'] );

        return $this->paginated( array_map( [ $this, 'row' ], $page['items'] ), $page['total'], $request['per_page'] );
    }

    /**
     * Take a doc out of Trash, with everything that went there with it.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response|\WP_Error `{ id, status }`
     */
    public function restore_item( $request ) {
        $doc = $this->trash->restore( $request['id'] );

        return is_wp_error( $doc ) ? $doc : rest_ensure_response(
            [
                'id'     => $doc->get_id(),
                'status' => $doc->get_status(),
            ]
        );
    }

    /**
     * Delete a doc that is in Trash for good, with everything that went there with it.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response|\WP_Error `{ deleted, id }`
     */
    public function delete_item( $request ) {
        $deleted = $this->trash->delete_trashed( $request['id'] );

        return is_wp_error( $deleted ) ? $deleted : rest_ensure_response(
            [
                'deleted' => true,
                'id'      => $request['id'],
            ]
        );
    }

    /**
     * Empty the Trash, a part of it with each request.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response `{ deleted, left }`
     */
    public function delete_items( $request ) {
        return rest_ensure_response( $this->trash->empty_trash() );
    }

    /**
     * A doc in Trash as the admin app reads it.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $item See DocTrash::listing().
     *
     * @return array Titles are plain text. The one of the parent is null when the current user may not edit it.
     */
    private function row( array $item ): array {
        $parent = $item['parent'];

        return [
            'id'         => $item['doc']->get_id(),
            'title'      => $item['doc']->get_plain_title(),
            'type'       => $item['type'],
            'parent'     => $parent ? $this->parent_row( $parent ) : null,
            'trashed_at' => $this->utc( $item['trashed_at'] ),
            'deleted_at' => $this->utc( $item['deleted_at'] ),
            'entries'    => $item['entries'],
        ];
    }

    /**
     * The doc or section above one in Trash.
     *
     * @since WEDOCS_SINCE
     *
     * @param Doc $doc Doc.
     *
     * @return array
     */
    private function parent_row( Doc $doc ): array {
        return [
            'id'      => $doc->get_id(),
            'title'   => current_user_can( 'edit_post', $doc->get_id() ) ? $doc->get_plain_title() : null,
            'trashed' => 'trash' === $doc->get_status(),
        ];
    }

    /**
     * A Unix time in the format of the REST API, null when there is none.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $time Unix time.
     *
     * @return string|null
     */
    private function utc( int $time ): ?string {
        return $time ? gmdate( 'Y-m-d\TH:i:s\Z', $time ) : null;
    }
}
