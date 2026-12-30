<?php

namespace WeDevs\WeDocs\Core;

use WeDevs\WeDocs\Framework\Contracts\Hookable;

/**
 * Starts weDocs.
 *
 * Holds no feature of its own: on plugins_loaded it asks the container for
 * every Hookable service and lets each one add its hooks.
 *
 * @since WEDOCS_SINCE
 */
final class Plugin {

    /**
     * The single instance.
     *
     * @var Plugin|null
     */
    private static $instance = null;

    /**
     * Private: use instance().
     */
    private function __construct() {}

    /**
     * Get the single instance.
     *
     * @since WEDOCS_SINCE
     *
     * @return Plugin
     */
    public static function instance(): Plugin {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Add the hooks of every Hookable service, once.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function boot(): void {
        if ( did_action( 'wedocs_loaded' ) ) {
            return;
        }

        foreach ( wedocs_get_container()->get( Hookable::class ) as $service ) {
            $service->register_hooks();
        }

        /**
         * Fires when weDocs has added its hooks.
         *
         * @since WEDOCS_SINCE
         */
        do_action( 'wedocs_loaded' );
    }

    /**
     * Get a service from the container.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $id Class or interface name.
     *
     * @return mixed
     */
    public function get( string $id ) {
        return wedocs_get_container()->get( $id );
    }

    /**
     * Get the plugin version.
     *
     * @since WEDOCS_SINCE
     *
     * @return string
     */
    public function version(): string {
        return WEDOCS_VERSION;
    }

    /**
     * Whether weDocs Pro is running.
     *
     * Pro answers through the filter once it has booted. A Pro that is on the
     * site but refused to boot has its classes loaded and none of its
     * features, and must count as absent.
     *
     * @since WEDOCS_SINCE
     *
     * @return bool
     */
    public function is_pro_exists(): bool {
        /**
         * Filters whether weDocs Pro is running.
         *
         * @since WEDOCS_SINCE
         *
         * @param bool $exists Whether Pro has booted. Default false.
         */
        return (bool) apply_filters( 'wedocs_is_pro_exists', false );
    }
}
