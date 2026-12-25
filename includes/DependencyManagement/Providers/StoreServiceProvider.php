<?php

namespace WeDevs\WeDocs\DependencyManagement\Providers;

use WeDevs\WeDocs\DependencyManagement\BaseServiceProvider;
use WeDevs\WeDocs\Services\DocTrash;
use WeDevs\WeDocs\Services\DocTree;
use WeDevs\WeDocs\Services\DocVisibility;
use WeDevs\WeDocs\Services\Promotion;
use WeDevs\WeDocs\Services\RateLimiter;
use WeDevs\WeDocs\Services\Settings;
use WeDevs\WeDocs\Services\Upgrader;
use WeDevs\WeDocs\Settings\SettingsFields;
use WeDevs\WeDocs\Stores\DocStore;
use WeDevs\WeDocs\Stores\HousekeepingStore;
use WeDevs\WeDocs\Stores\SettingsStore;

/**
 * The data stores, and the services that work on them.
 *
 * @since WEDOCS_SINCE
 */
class StoreServiceProvider extends BaseServiceProvider {

    /**
     * Classes this provider binds.
     *
     * @var string[]
     */
    protected $services = [
        DocStore::class,
        DocTree::class,
        DocVisibility::class,
        DocTrash::class,
        RateLimiter::class,
        SettingsStore::class,
        SettingsFields::class,
        Settings::class,
        HousekeepingStore::class,
        Upgrader::class,
        Promotion::class,
    ];

    /**
     * Bind the services and what each is built from.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register(): void {
        $this->share_with_implements_tags( DocStore::class );
        $this->share_with_implements_tags( DocTree::class )->addArgument( DocStore::class );
        $this->share_with_implements_tags( DocVisibility::class )->addArgument( DocStore::class );
        $this->share_with_implements_tags( DocTrash::class )->addArgument( DocStore::class );
        $this->share_with_implements_tags( RateLimiter::class );
        $this->share_with_implements_tags( SettingsStore::class );
        $this->share_with_implements_tags( SettingsFields::class );
        $this->share_with_implements_tags( Settings::class )->addArguments( [ SettingsStore::class, SettingsFields::class ] );
        $this->share_with_implements_tags( HousekeepingStore::class );
        $this->share_with_implements_tags( Upgrader::class )->addArgument( HousekeepingStore::class );
        $this->share_with_implements_tags( Promotion::class )->addArgument( HousekeepingStore::class );
    }
}
