<?php

namespace WeDevs\WeDocs\REST;

use WeDevs\WeDocs\Services\Migration;

/**
 * Bringing docs over from another plugin: `wedocs/v1/migration`.
 *
 * @since WEDOCS_SINCE
 */
class MigrationController extends RestController {

    /**
     * Route base.
     *
     * @var string
     */
    protected $rest_base = 'migration';

    /**
     * Migration.
     *
     * @var Migration
     */
    private $migration;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param Migration $migration Migration.
     */
    public function __construct( Migration $migration ) {
        $this->migration = $migration;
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
            [
                'methods'             => \WP_REST_Server::CREATABLE,
                'callback'            => [ $this, 'start' ],
                'permission_callback' => [ $this, 'admin_permissions_check' ],
                'args'                => [
                    'title' => [
                        'description' => __( 'Title of the doc that takes the migrated sections.', 'wedocs' ),
                        'type'        => 'string',
                        'default'     => '',
                    ],
                ],
            ],
        ] );

        register_rest_route( $this->namespace, '/' . $this->rest_base . '/step', [
            [
                'methods'             => \WP_REST_Server::CREATABLE,
                'callback'            => [ $this, 'step' ],
                'permission_callback' => [ $this, 'admin_permissions_check' ],
            ],
        ] );
    }

    /**
     * Who may migrate: administrators. It writes options and turns a plugin off.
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
     * Get what there is to migrate, and how far it is.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response
     */
    public function get_item( $request ) {
        return rest_ensure_response( $this->migration->state() );
    }

    /**
     * Start a migration.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response|\WP_Error
     */
    public function start( $request ) {
        $invalid = $this->too_long( $request['title'] );

        return $invalid ? $invalid : rest_ensure_response( $this->migration->start( $request['title'] ) );
    }

    /**
     * Bring the next sections and articles over.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response|\WP_Error
     */
    public function step( $request ) {
        return rest_ensure_response( $this->migration->step() );
    }
}
