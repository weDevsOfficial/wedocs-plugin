<?php

namespace WeDevs\WeDocs\REST;

use WeDevs\WeDocs\Models\Doc;
use WeDevs\WeDocs\Services\Analytics;
use WeDevs\WeDocs\Services\DocAccess;

/**
 * The numbers of the dashboard, and the views the browser reports:
 * `wedocs/v1/analytics`.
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
     * Who may read which doc.
     *
     * @var DocAccess
     */
    private $access;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param Analytics $analytics Analytics.
     * @param DocAccess $access    Who may read which doc.
     */
    public function __construct( Analytics $analytics, DocAccess $access ) {
        $this->analytics = $analytics;
        $this->access    = $access;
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

        register_rest_route( $this->namespace, '/' . $this->rest_base . '/view', [
            [
                'methods'             => \WP_REST_Server::CREATABLE,
                'callback'            => [ $this, 'count_view' ],
                'permission_callback' => [ $this, 'count_view_permissions_check' ],
                'args'                => [
                    'doc' => [
                        'description' => __( 'ID of the doc that was opened.', 'wedocs' ),
                        'required'    => true,
                    ] + $this->id_arg(),
                ],
            ],
        ] );
    }

    /**
     * Whose view is counted: whoever may read the doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return bool|\WP_Error The same for a doc that is not there and one that is closed.
     */
    public function count_view_permissions_check( $request ) {
        if ( Doc::POST_TYPE === get_post_type( $request['doc'] ) && $this->access->can_read( $request['doc'] ) ) {
            return true;
        }

        return new \WP_Error( 'rest_doc_invalid_id', __( 'Invalid doc ID.', 'wedocs' ), [ 'status' => 404 ] );
    }

    /**
     * Count the view of a doc that the browser had loaded before it was opened,
     * see Frontend\Prerender.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response Empty, whether it was counted or not.
     */
    public function count_view( $request ) {
        $this->analytics->count_view( $request['doc'] );

        return new \WP_REST_Response( null, 204 );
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
