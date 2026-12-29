<?php

namespace WeDevs\WeDocs\REST;

use WeDevs\WeDocs\Frontend\Icons;
use WeDevs\WeDocs\Services\DocAccess;

/**
 * The icons a doc can have, for the picker of the admin app: `wedocs/v1/icons`.
 *
 * @since WEDOCS_SINCE
 */
class IconsController extends RestController {

    /**
     * Route base.
     *
     * @var string
     */
    protected $rest_base = 'icons';

    /**
     * Who may do what with docs.
     *
     * @var DocAccess
     */
    private $access;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param DocAccess $access Who may do what with docs.
     */
    public function __construct( DocAccess $access ) {
        $this->access = $access;
    }

    /**
     * Register the route.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_routes() {
        register_rest_route( $this->namespace, '/' . $this->rest_base, [
            [
                'methods'             => \WP_REST_Server::READABLE,
                'callback'            => [ $this, 'get_items' ],
                'permission_callback' => [ $this, 'get_items_permissions_check' ],
            ],
        ] );
    }

    /**
     * Who may see the icons: whoever sees the docs in the admin app.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return bool|\WP_Error
     */
    public function get_items_permissions_check( $request ) {
        return $this->access->can_list() ? true : $this->permission_cap( 'edit_docs' );
    }

    /**
     * Get every icon: its name, the words that find it and its shapes.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response
     */
    public function get_items( $request ) {
        $icons = [];

        foreach ( Icons::all() as $name => [ $words, $shapes ] ) {
            $icons[] = compact( 'name', 'words', 'shapes' );
        }

        return rest_ensure_response( $icons );
    }
}
