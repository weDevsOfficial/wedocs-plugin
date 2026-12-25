<?php

namespace WeDevs\WeDocs\REST;

use WeDevs\WeDocs\Services\Settings;

/**
 * The settings screen of the admin app: `wedocs/v1/settings`.
 *
 * @since WEDOCS_SINCE
 */
class SettingsController extends RestController {

    /**
     * Route base.
     *
     * @var string
     */
    protected $rest_base = 'settings';

    /**
     * Settings.
     *
     * @var Settings
     */
    private $settings;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param Settings $settings Settings.
     */
    public function __construct( Settings $settings ) {
        $this->settings = $settings;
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
                'methods'             => \WP_REST_Server::EDITABLE,
                'callback'            => [ $this, 'update_item' ],
                'permission_callback' => [ $this, 'update_item_permissions_check' ],
                'args'                => [
                    'values' => [
                        'description'          => __( 'The settings to change, by key. The others stay as they are.', 'wedocs' ),
                        'required'             => true,
                        'type'                 => 'object',
                        'minProperties'        => 1,
                        'properties'           => $this->settings->schemas(),
                        'additionalProperties' => false,
                    ],
                ],
            ],
        ] );
    }

    /**
     * Who may read the settings.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return bool|\WP_Error
     */
    public function get_item_permissions_check( $request ) {
        return $this->settings->current_user_can_manage() ? true : $this->forbidden();
    }

    /**
     * Who may change the settings of a request.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return bool|\WP_Error
     */
    public function update_item_permissions_check( $request ) {
        if ( ! $this->settings->current_user_can_manage() ) {
            return $this->forbidden();
        }

        // WordPress also asks this after a read, for the Allow header, and then no values were sent.
        foreach ( array_keys( (array) $request['values'] ) as $path ) {
            if ( ! $this->settings->current_user_can_change( $path ) ) {
                return $this->forbidden();
            }
        }

        return true;
    }

    /**
     * Get the panels, the values, and which secrets are set.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response
     */
    public function get_item( $request ) {
        return rest_ensure_response( $this->settings->get() );
    }

    /**
     * Change some settings.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response|\WP_Error What get_item() gives, after the change.
     */
    public function update_item( $request ) {
        return rest_ensure_response( $this->settings->save( $request['values'] ) );
    }

    /**
     * The refusal, 401 for a visitor and 403 for a user.
     *
     * @since WEDOCS_SINCE
     *
     * @return \WP_Error
     */
    private function forbidden(): \WP_Error {
        return new \WP_Error( 'rest_forbidden', __( 'Sorry, you are not allowed to do that.', 'wedocs' ), [ 'status' => rest_authorization_required_code() ] );
    }
}
