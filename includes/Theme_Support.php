<?php

namespace WeDevs\WeDocs;

use WeDevs\WeDocs\Framework\Contracts\Hookable;

/**
 * Theme Support Class.
 *
 * @since 1.4
 */
class Theme_Support implements Hookable {

    /**
     * Theme wrapper class
     *
     * @var \WeDevs\WeDocs\Theme\Twenty_Seventeen
     */
    public $twenty17;

    /**
     * Theme wrapper class
     *
     * @var \WeDevs\WeDocs\Theme\Twenty_Fifteen
     */
    public $twenty15;

    /**
     * Theme wrapper class
     *
     * @var \WeDevs\WeDocs\Theme\Astra
     */
    public $astra;

    /**
     * Add the service's actions and filters.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_hooks(): void {
        $this->theme_support();
    }

    /**
     * Loads theme compatibility wrappers.
     *
     * @return void
     */
    public function theme_support() {
        $current_theme = get_template();

        switch ( $current_theme ) {
            case 'twentyseventeen':
                $this->twenty17 = new Theme\Twenty_Seventeen();
                $this->twenty17->register_hooks();
                break;

            case 'twentyfifteen':
                $this->twenty15 = new Theme\Twenty_Fifteen();
                $this->twenty15->register_hooks();
                break;

            case 'astra':
                $this->astra = new Theme\Astra();
                $this->astra->register_hooks();
                break;
        }
    }
}
