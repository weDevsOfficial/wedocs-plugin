<?php

namespace WeDevs\WeDocs\REST;

use WeDevs\WeDocs\Services\Promotion;

/**
 * The promotion on the screens of the admin app: `wedocs/v1/promotion`.
 *
 * @since WEDOCS_SINCE
 */
class PromotionController extends RestController {

    /**
     * Route base.
     *
     * @var string
     */
    protected $rest_base = 'promotion';

    /**
     * Promotion.
     *
     * @var Promotion
     */
    private $promotion;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param Promotion $promotion Promotion.
     */
    public function __construct( Promotion $promotion ) {
        $this->promotion = $promotion;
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
                'permission_callback' => [ $this, 'admin_permissions_check' ],
            ],
        ] );

        register_rest_route( $this->namespace, '/' . $this->rest_base . '/hide', [
            [
                'methods'             => \WP_REST_Server::CREATABLE,
                'callback'            => [ $this, 'hide' ],
                'permission_callback' => [ $this, 'admin_permissions_check' ],
                'args'                => [
                    'key' => [
                        'description' => __( 'Key of the promotion that is shown.', 'wedocs' ),
                        'required'    => true,
                        'type'        => 'string',
                        'minLength'   => 1,
                        'maxLength'   => 191,
                    ],
                ],
            ],
        ] );
    }

    /**
     * Who may see and close a promotion: administrators.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return bool|\WP_Error
     */
    public function admin_permissions_check( $request ) {
        return $this->permission_cap( 'manage_options' );
    }

    /**
     * Get the promotion to show, null when there is none.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response
     */
    public function get_item( $request ) {
        return rest_ensure_response( $this->promotion->current() );
    }

    /**
     * Do not show a promotion again.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response|\WP_Error `{ hidden: true }`
     */
    public function hide( $request ) {
        $hidden = $this->promotion->hide( $request['key'] );

        return is_wp_error( $hidden ) ? $hidden : rest_ensure_response( [ 'hidden' => $hidden ] );
    }
}
