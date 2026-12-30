<?php

namespace WeDevs\WeDocs\REST;

use WeDevs\WeDocs\Services\Upgrader;

/**
 * The update of the weDocs database: `wedocs/v1/upgrade`.
 *
 * Every route answers `{ status, need_upgrade }`.
 *
 * @since WEDOCS_SINCE
 */
class UpgraderController extends RestController {

    /**
     * Route base.
     *
     * @var string
     */
    protected $rest_base = 'upgrade';

    /**
     * Upgrader.
     *
     * @var Upgrader
     */
    private $upgrader;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param Upgrader $upgrader Upgrader.
     */
    public function __construct( Upgrader $upgrader ) {
        $this->upgrader = $upgrader;
    }

    /**
     * Register the routes.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_routes() {
        register_rest_route( $this->namespace, '/' . $this->rest_base, [
            [
                'methods'             => \WP_REST_Server::READABLE,
                'callback'            => [ $this, 'get_item' ],
                'permission_callback' => [ $this, 'get_item_permissions_check' ],
            ],
            [
                'methods'             => \WP_REST_Server::CREATABLE,
                'callback'            => [ $this, 'start' ],
                'permission_callback' => [ $this, 'run_permissions_check' ],
            ],
        ] );

        register_rest_route( $this->namespace, '/' . $this->rest_base . '/done', [
            [
                'methods'             => \WP_REST_Server::CREATABLE,
                'callback'            => [ $this, 'close' ],
                'permission_callback' => [ $this, 'run_permissions_check' ],
            ],
        ] );
    }

    /**
     * Who may see how far the update is: whoever can open the weDocs admin screen.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return bool|\WP_Error
     */
    public function get_item_permissions_check( $request ) {
        return current_user_can( wedocs_get_publish_cap() ) ? true : $this->permission_cap( 'edit_docs' );
    }

    /**
     * Who may run the update.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return bool|\WP_Error
     */
    public function run_permissions_check( $request ) {
        return $this->permission_cap( 'manage_options' );
    }

    /**
     * Get how far the update is.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response
     */
    public function get_item( $request ) {
        return rest_ensure_response( $this->upgrader->state() );
    }

    /**
     * Start the update in the background.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response|\WP_Error
     */
    public function start( $request ) {
        return rest_ensure_response( $this->upgrader->start() );
    }

    /**
     * Note that the user has seen the result.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response
     */
    public function close( $request ) {
        return rest_ensure_response( $this->upgrader->close() );
    }
}
