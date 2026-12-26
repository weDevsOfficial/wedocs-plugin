<?php

namespace WeDevs\WeDocs\Upgrader\Upgrades;

use WeDevs\WeDocs\Stores\HousekeepingStore;

class Upgrades {

    /**
     * Wedocs upgrader list.
     *
     * @var array $class_list
     *
     * @since 2.0.2
     */
    public $class_list = array(
        '2.0.2'  => V_2_0_2::class,
        '2.1.17' => V_2_1_17::class,
    );

    /**
     * Get wedocs installed version number.
     *
     * @since 2.0.2
     *
     * @return string
     */
    public function get_wedocs_installed_version() {
        return wedocs_get_container()->get( HousekeepingStore::class )->installed_version();
    }
}
