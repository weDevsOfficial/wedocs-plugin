<?php

namespace WeDevs\WeDocs\Theme;

use WeDevs\WeDocs\Framework\Contracts\Hookable;

/**
 * Twenty Seventeen Support
 */
class Astra implements Hookable {

    /**
     * Add the service's actions and filters.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_hooks(): void {
        add_filter( 'astra_page_layout', [ $this, 'page_layout' ] );
    }

    /**
     * Set the correct page layout
     *
     * @param  string $layout
     *
     * @return string
     */
    public function page_layout( $layout ) {

        if ( is_singular( 'docs' ) ) {
            return 'no-sidebar';
        }

        return $layout;
    }
}
