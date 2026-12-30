<?php

namespace WeDevs\WeDocs\Upgrader;

use WeDevs\WeDocs\Framework\Contracts\Hookable;
use WeDevs\WeDocs\Services\Upgrader as UpgraderService;

/**
 * Runs the update of the weDocs database in the background action.
 */
class Upgrader implements Hookable {

    /**
     * Upgrader service.
     *
     * @var UpgraderService
     */
    private $service;

    /**
     * Check upgrader version.
     *
     * @var bool $need_upgrade
     *
     * @since 2.0.2
     */
    protected $need_upgrade = false;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE Takes the service.
     *
     * @param UpgraderService $service Upgrader service.
     */
    public function __construct( UpgraderService $service ) {
        $this->service = $service;
    }

    /**
     * Add the service's actions and filters.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_hooks(): void {
        add_action( UpgraderService::ACTION, array( $this, 'do_upgrade' ) );
    }

    /**
     * Calculate upgrader version for run it.
     *
     * @since 2.0.2
     *
     * @return $this
     */
    public function calculate() {
        $this->need_upgrade = $this->service->state()['need_upgrade'];

        return $this;
    }

    /**
     * Check if upgrader run is required.
     *
     * @since 2.0.2
     *
     * @return bool
     */
    public function need_upgrade(): bool {
        return $this->need_upgrade;
    }

    /**
     * Upgrade necessary data.
     *
     * @since 2.0.2
     *
     * @return void
     */
    public function do_upgrade() {
        $this->service->run();
    }
}
