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
                'args'                => [
                    'days' => [
                        'description' => __( 'Days to look at, today included.', 'wedocs' ),
                        'type'        => 'integer',
                        'enum'        => [ 7, 30, 90 ],
                        'default'     => 30,
                    ],
                ],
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
        // Not wedocs_get_publish_cap(): that one also lets in who may only open one doc.
        return current_user_can( 'manage_categories' ) ? true : $this->permission_cap( 'edit_docs' );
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
        return rest_ensure_response( $this->analytics->stats( $request['days'] ) );
    }
}
