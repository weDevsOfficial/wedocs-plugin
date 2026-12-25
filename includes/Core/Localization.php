<?php

namespace WeDevs\WeDocs\Core;

use WeDevs\WeDocs\Framework\Contracts\Hookable;

/**
 * Loads the plugin's translations.
 *
 * @since WEDOCS_SINCE
 */
class Localization implements Hookable {

    /**
     * Add the service's actions and filters.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_hooks(): void {
        add_action( 'init', [ $this, 'localization_setup' ] );
    }

    /**
     * Initialize plugin for localization.
     *
     * @uses load_plugin_textdomain()
     *
     * @return void
     */
    public function localization_setup() {
        load_plugin_textdomain( 'wedocs', false, dirname( plugin_basename( WEDOCS_FILE ) ) . '/languages' );
    }
}
