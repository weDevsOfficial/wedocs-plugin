<?php

namespace WeDevs\WeDocs\Framework\Contracts;

/**
 * A service that attaches itself to WordPress hooks.
 *
 * A provider tags every service that implements this, and Plugin::boot()
 * calls register_hooks() on each of them once. A service adds its hooks
 * there, never in its constructor.
 *
 * @since WEDOCS_SINCE
 */
interface Hookable {

    /**
     * Add the service's actions and filters.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_hooks(): void;
}
