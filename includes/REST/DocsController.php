<?php

namespace WeDevs\WeDocs\REST;

use WeDevs\WeDocs\Frontend\Icons;
use WeDevs\WeDocs\Models\Doc;
use WeDevs\WeDocs\Services\DocAccess;
use WeDevs\WeDocs\Services\DocTrash;
use WeDevs\WeDocs\Services\DocTree;
use WeDevs\WeDocs\Services\DocVisibility;

/**
 * Docs, sections and articles for the admin app: `wedocs/v1/docs`.
 *
 * No response holds the content of a doc.
 *
 * @since WEDOCS_SINCE
 */
class DocsController extends RestController {

    /**
     * Route base.
     *
     * @var string
     */
    protected $rest_base = 'docs';

    /**
     * Doc tree.
     *
     * @var DocTree
     */
    private $tree;

    /**
     * Doc trash.
     *
     * @var DocTrash
     */
    private $trash;

    /**
     * Doc visibility.
     *
     * @var DocVisibility
     */
    private $visibility;

    /**
     * Doc access.
     *
     * @var DocAccess
     */
    private $access;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param DocTree       $tree       Doc tree.
     * @param DocTrash      $trash      Doc trash.
     * @param DocVisibility $visibility Doc visibility.
     * @param DocAccess     $access     Doc access.
     */
    public function __construct( DocTree $tree, DocTrash $trash, DocVisibility $visibility, DocAccess $access ) {
        $this->tree       = $tree;
        $this->trash      = $trash;
        $this->visibility = $visibility;
        $this->access     = $access;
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
                'permission_callback' => [ $this, 'get_items_permissions_check' ],
                'args'                => $this->get_collection_params(),
            ],
            [
                'methods'             => \WP_REST_Server::CREATABLE,
                'callback'            => [ $this, 'create_item' ],
                'permission_callback' => [ $this, 'create_item_permissions_check' ],
                'args'                => $this->field_args( true ),
            ],
        ] );

        register_rest_route( $this->namespace, $base . '/board', [
            [
                'methods'             => \WP_REST_Server::READABLE,
                'callback'            => [ $this, 'get_board' ],
                'permission_callback' => [ $this, 'get_items_permissions_check' ],
                'args'                => array_intersect_key( $this->get_collection_params(), array_flip( [ 'page', 'per_page' ] ) ),
            ],
        ] );

        register_rest_route( $this->namespace, $base . '/order', [
            [
                'methods'             => \WP_REST_Server::CREATABLE,
                'callback'            => [ $this, 'reorder_items' ],
                'permission_callback' => [ $this, 'reorder_items_permissions_check' ],
                'args'                => [
                    'ids'    => $this->ids_arg(),
                    'offset' => [
                        'description' => __( 'Position of the first doc, when the list starts on a later page.', 'wedocs' ),
                        'type'        => 'integer',
                        'default'     => 0,
                        'minimum'     => 0,
                        'maximum'     => 1000000,
                    ],
                    'seen'   => $this->seen_arg(),
                ],
            ],
        ] );

        register_rest_route( $this->namespace, $base . '/status', [
            [
                'methods'             => \WP_REST_Server::CREATABLE,
                'callback'            => [ $this, 'update_status' ],
                'permission_callback' => [ $this, 'update_status_permissions_check' ],
                'args'                => [
                    'ids'    => $this->ids_arg(),
                    'status' => [
                        'required' => true,
                        'type'     => 'string',
                        'enum'     => [ 'publish', 'private' ],
                    ],
                ],
            ],
        ] );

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
                'args'                => $this->field_args() + [ 'seen' => $this->seen_arg() ],
            ],
            [
                'methods'             => \WP_REST_Server::DELETABLE,
                'callback'            => [ $this, 'delete_item' ],
                'permission_callback' => [ $this, 'delete_item_permissions_check' ],
                'args'                => [
                    'force' => [
                        'description' => __( 'Whether to skip Trash and delete permanently.', 'wedocs' ),
                        'type'        => 'boolean',
                        'default'     => false,
                    ],
                ],
            ],
        ] );

        register_rest_route( $this->namespace, $item . '/tree', [
            'args' => [ 'id' => $this->id_arg() ],
            [
                'methods'             => \WP_REST_Server::READABLE,
                'callback'            => [ $this, 'get_tree' ],
                'permission_callback' => [ $this, 'get_item_permissions_check' ],
            ],
        ] );
    }

    /**
     * Arguments of the list.
     *
     * @since WEDOCS_SINCE
     *
     * @return array
     */
    public function get_collection_params() {
        return parent::get_collection_params() + [
            'status' => [
                'description' => __( 'Limit results to one status. Left out, everything but Trash is listed.', 'wedocs' ),
                'type'        => 'string',
                'enum'        => array_merge( Doc::LISTED_STATUSES, [ 'trash' ] ),
            ],
        ];
    }

    /**
     * Arguments for the values of a doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param bool $creating Whether they are for a new doc.
     *
     * @return array
     */
    private function field_args( bool $creating = false ): array {
        $args = [
            'title'      => [
                'type'     => 'string',
                'required' => $creating,
            ],
            'status'     => [
                'type' => 'string',
                'enum' => [ 'publish', 'draft', 'pending', 'private' ],
            ],
            'slug'       => [
                'type'      => 'string',
                'maxLength' => 200,
            ],
            'parent'     => [
                'type'    => 'integer',
                'minimum' => 0,
            ],
            'menu_order' => [
                'type'    => 'integer',
                'minimum' => 0,
                'maximum' => 2147483647,
            ],
            'icon'       => [
                'description'       => __( 'Name of the icon of a doc or section, empty for none. See the route icons.', 'wedocs' ),
                'type'              => 'string',
                'validate_callback' => [ $this, 'validate_icon' ],
            ],
            'meta'       => [
                'type'                 => 'object',
                'additionalProperties' => false,
                'properties'           => [
                    '_is_vendor_doc' => [
                        'description' => __( 'Whether only Dokan vendors see the doc. A section or article follows its doc.', 'wedocs' ),
                        'type'        => 'string',
                        'enum'        => [ '0', '1' ],
                    ],
                ],
            ],
        ];

        if ( $creating ) {
            $args['status']['default'] = 'draft';
        }

        return $args;
    }

    /**
     * Whether the icon of a request is one of ours.
     *
     * @since WEDOCS_SINCE
     *
     * @param mixed $icon Name.
     *
     * @return bool
     */
    public function validate_icon( $icon ): bool {
        return '' === $icon || ( is_string( $icon ) && Icons::has( $icon ) );
    }

    /**
     * Argument with what the client shows, so that a window that is out of date moves nothing.
     *
     * @since WEDOCS_SINCE
     *
     * @return array
     */
    private function seen_arg(): array {
        return [
            'description' => __( 'What is below a doc or section now, in order. The request is refused when that was changed.', 'wedocs' ),
            'type'        => 'array',
            'default'     => [],
            // Where the doc was, and where it goes.
            'maxItems'    => 2,
            'items'       => [
                'type'                 => 'object',
                'additionalProperties' => false,
                'properties'           => [
                    'parent' => [
                        'type'     => 'integer',
                        'minimum'  => 1,
                        'required' => true,
                    ],
                    'ids'    => [
                        'type'     => 'array',
                        'items'    => [
                            'type'    => 'integer',
                            'minimum' => 1,
                        ],
                        'required' => true,
                    ],
                ],
            ],
        ];
    }

    /**
     * Who may list docs: whoever can open the weDocs admin screen.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return bool|\WP_Error
     */
    public function get_items_permissions_check( $request ) {
        // What is in Trash has no doc above it to judge it by.
        return 'trash' !== $request['status'] && $this->access->can_list() ? true : $this->permission_cap( 'edit_docs' );
    }

    /**
     * Who may create a doc with the values given.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return bool|\WP_Error
     */
    public function create_item_permissions_check( $request ) {
        $allowed = $this->permission_cap( 'edit_docs' );

        if ( true === $allowed && ! $request['parent'] && ! $this->access->can_create() ) {
            $allowed = $this->place_refused( 0 );
        }

        return true === $allowed ? $this->fields_permission( $request, new Doc() ) : $allowed;
    }

    /**
     * Who may read a doc, and what is below it, in the admin app.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return bool|\WP_Error
     */
    public function get_item_permissions_check( $request ) {
        $allowed = $this->doc_permission( (int) $request['id'] );

        if ( true !== $allowed || $this->visibility->is_visible( (int) $request['id'] ) ) {
            return $allowed;
        }

        return new \WP_Error( 'rest_forbidden', __( 'Sorry, you are not allowed to do that.', 'wedocs' ), [ 'status' => rest_authorization_required_code() ] );
    }

    /**
     * Who may change a doc to the values given.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return bool|\WP_Error
     */
    public function update_item_permissions_check( $request ) {
        $allowed = $this->doc_permission( (int) $request['id'] );

        return true === $allowed ? $this->fields_permission( $request, $this->tree->get( (int) $request['id'] ) ) : $allowed;
    }

    /**
     * Who may trash or delete a doc: whoever may edit it and
     * everything that goes with it (weDocs grants no role the delete
     * capabilities of docs).
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return bool|\WP_Error
     */
    public function delete_item_permissions_check( $request ) {
        $allowed = $this->doc_permission( (int) $request['id'] );

        if ( true !== $allowed ) {
            return $allowed;
        }

        foreach ( $this->trash->branch( (int) $request['id'] ) as $doc ) {
            if ( ! current_user_can( 'edit_post', $doc->get_id() ) ) {
                return new \WP_Error( 'wedocs_permission_failure', __( 'This documentation contains articles you cannot delete.', 'wedocs' ), [ 'status' => rest_authorization_required_code() ] );
            }
        }

        return true;
    }

    /**
     * Who may reorder docs. DocTree::reorder() checks each doc.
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
     * Who may publish docs or make them private. DocTree::set_status() checks each doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return bool|\WP_Error
     */
    public function update_status_permissions_check( $request ) {
        $allowed = $this->permission_cap( 'edit_docs' );

        return true === $allowed ? $this->publish_permission() : $allowed;
    }

    /**
     * List root docs with the number of sections and articles in each.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response
     */
    public function get_items( $request ) {
        $page = $this->tree->roots(
            [
                'statuses' => $request['status'] ? [ $request['status'] ] : Doc::LISTED_STATUSES,
                'search'   => trim( sanitize_text_field( $request['search'] ) ),
                'page'     => $request['page'],
                'per_page' => $request['per_page'],
            ]
        );
        $rows = [];

        foreach ( $page['items'] as $doc ) {
            $rows[] = $this->row( $doc ) + [
                'sections_count' => $page['counts'][ $doc->get_id() ]['sections'],
                'articles_count' => $page['counts'][ $doc->get_id() ]['articles'],
            ];
        }

        return $this->paginated( $rows, $page['total'], $request['per_page'] );
    }

    /**
     * One page of the docs with their sections and articles, for the board.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response
     */
    public function get_board( $request ) {
        $board = $this->tree->board(
            [
                'statuses' => Doc::LISTED_STATUSES,
                'search'   => '',
                'page'     => $request['page'],
                'per_page' => $request['per_page'],
            ]
        );
        $rows  = [];

        foreach ( $board['items'] as $doc ) {
            $sections = [];

            foreach ( $board['children'][ $doc->get_id() ] ?? [] as $section ) {
                $sections[] = $this->board_row( $section ) + [
                    'editor'   => $board['editors'][ $section->get_editor_id() ] ?? null,
                    'articles' => $this->articles( $section->get_id(), $board['children'] ),
                ];
            }

            $rows[] = $this->board_row( $doc ) + [
                'vendor'   => '1' === $doc->get_vendor_flag(),
                'sections' => $sections,
            ];
        }

        return $this->paginated( $rows, $board['total'], $request['per_page'] );
    }

    /**
     * Get one doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response
     */
    public function get_item( $request ) {
        return rest_ensure_response( $this->row( $this->tree->get( $request['id'] ) ) );
    }

    /**
     * Get everything below a doc or section, as one flat list: each row names its parent.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response
     */
    public function get_tree( $request ) {
        return rest_ensure_response( array_map( [ $this, 'row' ], $this->tree->below( $request['id'] ) ) );
    }

    /**
     * Create a doc, section or article.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response|\WP_Error
     */
    public function create_item( $request ) {
        $invalid = $this->title_error( $request );

        return $invalid ? $invalid : $this->answer( $this->tree->create( $this->fields( $request ) ), 201 );
    }

    /**
     * Change some values of a doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response|\WP_Error
     */
    public function update_item( $request ) {
        $invalid = $this->title_error( $request );

        return $invalid ? $invalid : $this->answer( $this->tree->update( $request['id'], $this->fields( $request ), $request['seen'] ) );
    }

    /**
     * Move a doc to Trash, or delete it for good with `force`, with everything below it.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response|\WP_Error The doc in Trash, or `{ deleted, id }`.
     */
    public function delete_item( $request ) {
        if ( ! $request['force'] ) {
            return $this->answer( $this->trash->trash( $request['id'] ) );
        }

        $deleted = $this->trash->delete( $request['id'] );

        return is_wp_error( $deleted ) ? $deleted : rest_ensure_response(
            [
                'deleted' => true,
                'id'      => $deleted->get_id(),
            ]
        );
    }

    /**
     * Put docs in the order of their IDs in the request.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response|\WP_Error `{ updated: ids }`
     */
    public function reorder_items( $request ) {
        return $this->answer_updated( $this->tree->reorder( $request['ids'], $request['offset'], $request['seen'] ) );
    }

    /**
     * Publish docs or make them private, with everything below them.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response|\WP_Error `{ updated: ids }`
     */
    public function update_status( $request ) {
        return $this->answer_updated( $this->tree->set_status( $request['ids'], $request['status'] ) );
    }

    /**
     * Whether an ID is a doc the current user may edit.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Post ID.
     *
     * @return bool|\WP_Error
     */
    private function doc_permission( int $id ) {
        if ( ! $this->tree->get( $id ) ) {
            return new \WP_Error( 'rest_doc_invalid_id', __( 'Invalid doc ID.', 'wedocs' ), [ 'status' => 404 ] );
        }

        return $this->permission_cap( 'edit_post', $id );
    }

    /**
     * Whether the current user may publish docs, which includes making them private.
     *
     * @since WEDOCS_SINCE
     *
     * @return bool|\WP_Error
     */
    private function publish_permission() {
        return $this->permission_cap( get_post_type_object( Doc::POST_TYPE )->cap->publish_posts );
    }

    /**
     * Whether the current user may give a doc the values of a request.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     * @param Doc              $doc     The doc as it is now.
     *
     * @return bool|\WP_Error
     */
    private function fields_permission( $request, Doc $doc ) {
        $allowed = true;
        $parent  = (int) $request['parent'];

        if ( in_array( $request['status'], [ 'publish', 'private' ], true ) && $request['status'] !== $doc->get_status() ) {
            $allowed = $this->publish_permission();
        }

        // Another place in the tree needs a say over that place too, and at the
        // top it is a new doc. A place that does not exist is for the service to refuse.
        if ( true === $allowed && isset( $request['parent'] ) && $parent !== $doc->get_parent() && ( ! $parent || $this->tree->get( $parent ) ) ) {
            $allowed = $this->access->can_place( $parent ) ? true : $this->place_refused( $parent );
        }

        if ( true === $allowed && isset( $request['meta'] ) ) {
            $allowed = $this->permission_cap( 'edit_docs' );
        }

        return $allowed;
    }

    /**
     * The error for a place in the tree the current user may not put a doc in.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $parent_id Post ID of the one above, 0 for the top.
     *
     * @return \WP_Error
     */
    private function place_refused( int $parent_id ): \WP_Error {
        return new \WP_Error( 'wedocs_permission_failure', $this->access->refusal( $parent_id ), [ 'status' => rest_authorization_required_code() ] );
    }

    /**
     * The error for a title that is empty or too long, null when it is fine or not sent.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_Error|null
     */
    private function title_error( $request ): ?\WP_Error {
        if ( ! isset( $request['title'] ) ) {
            return null;
        }

        if ( '' === trim( $request['title'] ) ) {
            return new \WP_Error( 'wedocs_title_required', __( 'A title is required.', 'wedocs' ), [ 'status' => 400 ] );
        }

        return $this->too_long( $request['title'] );
    }

    /**
     * The values of a request by the names a Doc carries them under.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return array
     */
    private function fields( $request ): array {
        $fields = array_intersect_key( $request->get_params(), array_flip( [ 'title', 'status', 'slug', 'parent', 'menu_order', 'icon' ] ) );

        if ( isset( $request['meta']['_is_vendor_doc'] ) ) {
            $fields['vendor_flag'] = $request['meta']['_is_vendor_doc'];
        }

        return $fields;
    }

    /**
     * Answer with a doc, or with the error a service gave instead.
     *
     * @since WEDOCS_SINCE
     *
     * @param Doc|\WP_Error $doc    Doc.
     * @param int           $status HTTP status.
     *
     * @return \WP_REST_Response|\WP_Error
     */
    private function answer( $doc, int $status = 200 ) {
        return is_wp_error( $doc ) ? $doc : new \WP_REST_Response( $this->row( $doc ), $status );
    }

    /**
     * Answer a bulk request with the IDs that were changed, or with the error.
     *
     * @since WEDOCS_SINCE
     *
     * @param int[]|\WP_Error $ids Post IDs.
     *
     * @return \WP_REST_Response|\WP_Error
     */
    private function answer_updated( $ids ) {
        return is_wp_error( $ids ) ? $ids : rest_ensure_response( [ 'updated' => $ids ] );
    }

    /**
     * A doc as the admin app reads it.
     *
     * @since WEDOCS_SINCE
     *
     * @param Doc $doc Doc.
     *
     * @return array
     */
    private function row( Doc $doc ): array {
        $title = [ 'rendered' => get_the_title( $doc->get_id() ) ];

        // For the quick edit form: the rendered title has "Private:" and entities in it.
        if ( current_user_can( 'edit_post', $doc->get_id() ) ) {
            $title['raw'] = $doc->get_title();
        }

        return [
            'id'            => $doc->get_id(),
            'parent'        => $doc->get_parent(),
            'menu_order'    => $doc->get_menu_order(),
            'title'         => $title,
            'status'        => $doc->get_status(),
            'slug'          => $doc->get_slug(),
            'modified'      => $this->cast_date( $doc->get_modified() ),
            'comment_count' => $doc->get_comment_count(),
            'link'          => get_permalink( $doc->get_id() ),
            'meta'          => [ '_is_vendor_doc' => $doc->get_vendor_flag() ],
        ];
    }

    /**
     * A doc, section or article on the board.
     *
     * @since WEDOCS_SINCE
     *
     * @param Doc $doc Doc.
     *
     * @return array The title is plain text; edit_url is null when the current
     *               user may not edit the doc.
     */
    private function board_row( Doc $doc ): array {
        $modified = $this->cast_date( $doc->get_modified_gmt() );

        return [
            'id'       => $doc->get_id(),
            'title'    => $this->plain_title( $doc ),
            'status'   => $doc->get_status(),
            'modified' => $modified ? $modified . 'Z' : null,
            'edit_url' => get_edit_post_link( $doc->get_id(), 'raw' ),
            'parent'   => $doc->get_parent(),
            'slug'     => $doc->get_slug(),
            'link'     => (string) get_permalink( $doc->get_id() ),
            'comments' => $doc->get_comment_count(),
            'icon'     => $doc->get_icon(),
        ];
    }

    /**
     * Every article below a section, at any depth, in reading order.
     *
     * @since WEDOCS_SINCE
     *
     * @param int     $id       Post ID.
     * @param array[] $children Parent ID => Docs.
     *
     * @return array[]
     */
    private function articles( int $id, array $children ): array {
        $articles = [];

        foreach ( $children[ $id ] ?? [] as $doc ) {
            $articles[] = $this->board_row( $doc );

            array_push( $articles, ...$this->articles( $doc->get_id(), $children ) );
        }

        return $articles;
    }

    /**
     * The title as text, for a client that escapes it itself.
     *
     * @since WEDOCS_SINCE
     *
     * @param Doc $doc Doc.
     *
     * @return string
     */
    private function plain_title( Doc $doc ): string {
        return html_entity_decode( wp_strip_all_tags( $doc->get_title() ), ENT_QUOTES, 'UTF-8' );
    }
}
