<?php

namespace WeDevs\WeDocs\Core;

use WeDevs\WeDocs\Framework\Contracts\Hookable;

/**
 * Registers the plugin's widgets.
 *
 * @since WEDOCS_SINCE
 */
class Widgets implements Hookable {

    /**
     * Add the service's actions and filters.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_hooks(): void {
        add_action( 'widgets_init', [ $this, 'register_widget' ] );
    }

    /**
     * Register the search widget.
     *
     * @return void
     */
    public function register_widget() {
        register_widget( 'WeDevs\WeDocs\Widget' );
    }
}
