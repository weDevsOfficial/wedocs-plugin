<?php

namespace WeDevs\WeDocs\Core;

use WeDevs\WeDocs\Admin;
use WeDevs\WeDocs\Admin\Migrate;
use WeDevs\WeDocs\Ajax;
use WeDevs\WeDocs\API;
use WeDevs\WeDocs\Assets;
use WeDevs\WeDocs\Capability;
use WeDevs\WeDocs\Dokan\VendorDashboard;
use WeDevs\WeDocs\Elementor;
use WeDevs\WeDocs\Framework\Contracts\Hookable;
use WeDevs\WeDocs\Frontend;
use WeDevs\WeDocs\Post_Types;
use WeDevs\WeDocs\Services\Analytics;
use WeDevs\WeDocs\Services\DocTrash;
use WeDevs\WeDocs\Services\DocVisibility;
use WeDevs\WeDocs\Templates\TemplateManager;
use WeDevs\WeDocs\Upgrader\Upgrader;

/**
 * Starts the services that wait for the theme, and keeps the old names.
 *
 * Plugin::boot() starts the others. These were classes that the WeDocs class
 * built on after_setup_theme, some only on some requests, and still start at
 * that moment, in that order and under those conditions. `wedocs()->api` and
 * the other old names answer with them.
 *
 * @since WEDOCS_SINCE
 */
class LegacyServices implements Hookable {

    /**
     * The started services, by the name `wedocs()` exposes them under.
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
     * Start the services.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function init_classes() {
        $this->start( 'post_type', Post_Types::class );

        // Plugin::boot() has started these.
        $this->services['doc_visibility'] = wedocs_get_container()->get( DocVisibility::class );
        $this->services['doc_trash']      = wedocs_get_container()->get( DocTrash::class );
        $this->services['analytics']      = wedocs_get_container()->get( Analytics::class );

        if ( is_admin() ) {
            $this->start( 'admin', Admin::class );
        } else {
            $this->start( 'frontend', Frontend::class );
        }

        if ( wp_doing_ajax() ) {
            $this->start( 'ajax', Ajax::class );
        }

        $this->start( 'api', API::class );
        $this->start( 'assets', Assets::class );
        $this->start( 'migrate', Migrate::class );
        $this->start( 'upgrader', Upgrader::class );
        $this->start( 'capability', Capability::class );
        $this->start( 'templates', TemplateManager::class );

        // Initialize Elementor integration if Elementor is active
        if ( did_action( 'elementor/loaded' ) ) {
            $this->start( 'elementor', Elementor::class );
        }

        // Initialize Dokan vendor dashboard integration if Dokan is active
        if ( function_exists( 'dokan' ) ) {
            $this->start( 'dokan_vendor_dashboard', VendorDashboard::class );
        }
    }

    /**
     * Start a service, and keep it under its old name.
     *
     * @since WEDOCS_SINCE
     *
     * @param string                 $key   Name, such as `api`.
     * @param class-string<Hookable> $class Class name.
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
