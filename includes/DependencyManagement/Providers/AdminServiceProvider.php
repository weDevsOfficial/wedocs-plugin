<?php

namespace WeDevs\WeDocs\DependencyManagement\Providers;

use WeDevs\WeDocs\Admin\Migrate;
use WeDevs\WeDocs\DependencyManagement\BaseServiceProvider;
use WeDevs\WeDocs\Services\Migration;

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
        $this->share_for_later( Migrate::class )->addArgument( Migration::class );
    }
}
