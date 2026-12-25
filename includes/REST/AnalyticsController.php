<?php

namespace WeDevs\WeDocs\REST;

use WeDevs\WeDocs\Services\Analytics;

/**
 * The numbers of the dashboard: `wedocs/v1/analytics`.
 *
 * @since WEDOCS_SINCE
 */
class AnalyticsController extends RestController {

    /**
     * Route base.
     *
     * @var string
     */
    protected $rest_base = 'analytics';

    /**
     * Analytics.
     *
     * @var Analytics
     */
    private $analytics;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param Analytics $analytics Analytics.
     */
    public function __construct( Analytics $analytics ) {
        $this->analytics = $analytics;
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
                'callback'            => [ $this, 'get_items' ],
                'permission_callback' => [ $this, 'get_items_permissions_check' ],
            ],
        ] );
    }

    /**
     * Who may read the numbers: whoever sees the dashboard.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return bool|\WP_Error
     */
    public function get_items_permissions_check( $request ) {
        return current_user_can( wedocs_get_publish_cap() ) ? true : $this->permission_cap( 'manage_options' );
    }

    /**
     * Get the numbers of the dashboard.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response
     */
    public function get_items( $request ) {
        return rest_ensure_response( $this->analytics->stats() );
    }
}
