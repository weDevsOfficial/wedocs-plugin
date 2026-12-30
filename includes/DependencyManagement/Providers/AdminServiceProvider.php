<?php

namespace WeDevs\WeDocs\DependencyManagement\Providers;

use WeDevs\WeDocs\Admin;
use WeDevs\WeDocs\Admin\Docs_List_Table;
use WeDevs\WeDocs\Admin\Menu;
use WeDevs\WeDocs\Admin\Migrate;
use WeDevs\WeDocs\DependencyManagement\BaseServiceProvider;
use WeDevs\WeDocs\Services\Migration;
use WeDevs\WeDocs\Services\Promotion;
use WeDevs\WeDocs\Services\Upgrader;
use WeDevs\WeDocs\Services\Voting;

/**
 * The screens of WordPress that weDocs has a part in. LegacyServices starts them.
 *
 * The page of weDocs itself, Admin\App, starts with the plugin: see CoreServiceProvider.
 *
 * @since WEDOCS_SINCE
 */
class AdminServiceProvider extends BaseServiceProvider {

    /**
     * Classes this provider binds.
     *
     * @var string[]
     */
    protected $services = [
        Admin::class,
        Admin\Admin::class,
        Menu::class,
        Docs_List_Table::class,
        Admin\Promotion::class,
        Migrate::class,
    ];

    /**
     * Bind the services and what each is built from.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register(): void {
        // Admin starts the four after it.
        $this->share_for_later( Admin::class )->addArguments( [ Admin\Admin::class, Docs_List_Table::class, Upgrader::class ] );
        $this->share_for_later( Admin\Admin::class )->addArguments( [ Menu::class, Admin\Promotion::class, Promotion::class ] );
        $this->share_for_later( Menu::class );
        $this->share_for_later( Docs_List_Table::class )->addArgument( Voting::class );
        $this->share_for_later( Admin\Promotion::class )->addArgument( Promotion::class );
        $this->share_for_later( Migrate::class )->addArgument( Migration::class );
    }
}
