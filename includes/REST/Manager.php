<?php

namespace WeDevs\WeDocs\REST;

use WeDevs\WeDocs\Framework\Contracts\Hookable;
use WeDevs\WeDocs\REST\Contracts\RestRoute;

/**
 * Registers the routes of every REST controller.
 *
 * @since WEDOCS_SINCE
 */
class Manager implements Hookable {

    /**
     * Add the service's actions and filters.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_hooks(): void {
        add_action( 'rest_api_init', [ $this, 'register_routes' ] );
    }

    /**
     * Register the routes of the container's controllers.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_routes(): void {
        /**
         * Filters the REST controllers of weDocs.
         *
         * @since WEDOCS_SINCE
         *
         * @param RestRoute[] $controllers Controllers.
         */
        $controllers = apply_filters( 'wedocs_rest_controllers', wedocs_get_container()->get( RestRoute::class ) );

        foreach ( $controllers as $controller ) {
            if ( $controller instanceof RestRoute ) {
                $controller->register_routes();
            }
        }
    }
}
