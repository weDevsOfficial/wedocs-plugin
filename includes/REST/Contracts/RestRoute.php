<?php

namespace WeDevs\WeDocs\REST\Contracts;

/**
 * Contract for a REST controller.
 *
 * The container tags every service that implements it, and REST\Manager
 * registers the routes of each.
 *
 * @since WEDOCS_SINCE
 */
interface RestRoute {

    /**
     * Register the controller's routes.
     *
     * Without a return type, so that WP_REST_Controller fits it.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_routes();
}
