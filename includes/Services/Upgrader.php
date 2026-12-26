<?php

namespace WeDevs\WeDocs\Services;

use WeDevs\WeDocs\Stores\HousekeepingStore;
use WeDevs\WeDocs\Upgrader\Upgrades\Upgrades;

/**
 * Starts the update of the weDocs database and tells how far it is.
 *
 * WeDevs\WeDocs\Upgrader\Upgrader calls run(), in a background action.
 *
 * @since WEDOCS_SINCE
 */
class Upgrader {

    /**
     * Background action, and its group.
     *
     * @var string
     */
    const ACTION = 'wedocs_upgrader_runner';
    const GROUP  = 'wedocs_upgrader';

    /**
     * Housekeeping store.
     *
     * @var HousekeepingStore
     */
    private $store;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param HousekeepingStore $store Housekeeping store.
     */
    public function __construct( HousekeepingStore $store ) {
        $this->store = $store;
    }

    /**
     * Whether an update is needed, and how far the last one is.
     *
     * @since WEDOCS_SINCE
     *
     * @return array{status: string, need_upgrade: bool}
     */
    public function state(): array {
        $upgrades = new Upgrades();

        return [
            'status'       => $this->store->upgrade_status(),
            // No stored version, as on a site of a network, counts as the oldest.
            'need_upgrade' => version_compare( array_key_last( $upgrades->class_list ), $upgrades->get_wedocs_installed_version(), '>' ),
        ];
    }

    /**
     * Start the update in the background. One that is waiting is not added again.
     *
     * @since WEDOCS_SINCE
     *
     * @return array|\WP_Error What state() gives.
     */
    public function start() {
        $waiting = 'running' === $this->store->upgrade_status() && as_has_scheduled_action( self::ACTION, [], self::GROUP );

        if ( ! $waiting && ! as_enqueue_async_action( self::ACTION, [], self::GROUP ) ) {
            return new \WP_Error( 'wedocs_upgrade_not_started', __( 'The database update could not be started. Please try again.', 'wedocs' ), [ 'status' => 500 ] );
        }

        $this->store->set_upgrade_status( 'running' );

        return $this->state();
    }

    /**
     * Update the database: every step that is newer than the installed version, the oldest first.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function run(): void {
        $first = null;

        foreach ( array_reverse( ( new Upgrades() )->class_list ) as $class_name ) {
            $upgrade = new $class_name();

            if ( $first ) {
                $upgrade->setUpgrade( $first );
            }

            $first = $upgrade;
        }

        // Each calls the next one.
        $first->check();
        $this->store->set_upgrade_status( 'done' );
    }

    /**
     * Whether this is the first visit to the admin after weDocs was activated. Says so once.
     *
     * @since WEDOCS_SINCE
     *
     * @return bool
     */
    public function is_first_visit(): bool {
        return $this->store->take_activation();
    }

    /**
     * Note that the user has seen the result.
     *
     * @since WEDOCS_SINCE
     *
     * @return array What state() gives.
     */
    public function close(): array {
        $this->store->set_upgrade_status( 'close' );

        return $this->state();
    }
}
