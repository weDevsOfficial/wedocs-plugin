<?php

namespace WeDevs\WeDocs\Core;

use WeDevs\WeDocs\Framework\Contracts\Hookable;

/**
 * Starts the classes written before the container.
 *
 * Those classes add their hooks in their constructors, so building one starts
 * it. This service builds them through the container at the moment, in the
 * order and under the conditions the WeDocs class did, and keeps each under
 * its old name so that `wedocs()->api` and the others still answer.
 *
 * @since WEDOCS_SINCE
 */
class LegacyServices implements Hookable {

    /**
     * The started classes, by the name `wedocs()` exposes them under.
     *
     * @var array
     */
    private $services = [];

    /**
     * Add the service's actions and filters.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_hooks(): void {
        add_action( 'after_setup_theme', [ $this, 'init_classes' ] );
    }

    /**
     * Initialize the classes.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function init_classes() {
        $container = wedocs_get_container();

        $this->services['post_type'] = $container->get( \WeDevs\WeDocs\Post_Types::class );

        // Sections and articles follow the visibility of the doc above them.
        $this->services['doc_visibility'] = $container->get( \WeDevs\WeDocs\Services\DocVisibility::class );

        // Sections and articles go to Trash, and come back, with their doc.
        $this->services['doc_trash'] = $container->get( \WeDevs\WeDocs\Services\DocTrash::class );

        if ( is_admin() ) {
            $this->services['admin'] = $container->get( \WeDevs\WeDocs\Admin::class );
        } else {
            $this->services['frontend'] = $container->get( \WeDevs\WeDocs\Frontend::class );
        }

        if ( wp_doing_ajax() ) {
            $this->services['ajax'] = $container->get( \WeDevs\WeDocs\Ajax::class );
        }

        $this->services['api']        = $container->get( \WeDevs\WeDocs\API::class );
        $this->services['analytics']  = $container->get( \WeDevs\WeDocs\Services\Analytics::class );
        $this->services['assets']     = $container->get( \WeDevs\WeDocs\Assets::class );
        $this->services['migrate']    = $container->get( \WeDevs\WeDocs\Admin\Migrate::class );
        $this->services['upgrader']   = $container->get( \WeDevs\WeDocs\Upgrader\Upgrader::class );
        $this->start( 'capability', \WeDevs\WeDocs\Capability::class );
        $this->services['templates']  = $container->get( \WeDevs\WeDocs\Templates\TemplateManager::class );

        // Initialize Elementor integration if Elementor is active
        if ( did_action( 'elementor/loaded' ) ) {
            $this->services['elementor'] = $container->get( \WeDevs\WeDocs\Elementor::class );
        }

        // Initialize Dokan vendor dashboard integration if Dokan is active
        if ( function_exists( 'dokan' ) ) {
            $this->services['dokan_vendor_dashboard'] = $container->get( \WeDevs\WeDocs\Dokan\VendorDashboard::class );
        }
    }

    /**
     * Start a service, and keep it under its old name.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $key   Name, such as `api`.
     * @param string $class Class name of a Hookable service.
     *
     * @return void
     */
    private function start( $key, $class ): void {
        $this->services[ $key ] = wedocs_get_container()->get( $class );
        $this->services[ $key ]->register_hooks();
    }

    /**
     * Whether a class was started under the given name.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $key Name, such as `api`.
     *
     * @return bool
     */
    public function has( $key ): bool {
        return array_key_exists( $key, $this->services );
    }

    /**
     * Get the class started under the given name.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $key Name, such as `api`.
     *
     * @return object
     */
    public function get( $key ) {
        return $this->services[ $key ];
    }
}
