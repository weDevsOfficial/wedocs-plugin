<?php

namespace WeDevs\WeDocs\DependencyManagement\Providers;

use WeDevs\WeDocs\Admin\App;
use WeDevs\WeDocs\Assets;
use WeDevs\WeDocs\Capability;
use WeDevs\WeDocs\Core\Blocks;
use WeDevs\WeDocs\Core\LegacyServices;
use WeDevs\WeDocs\Core\Localization;
use WeDevs\WeDocs\Core\ProGuard;
use WeDevs\WeDocs\Core\Widgets;
use WeDevs\WeDocs\DependencyManagement\BaseServiceProvider;
use WeDevs\WeDocs\Dokan\VendorDashboard;
use WeDevs\WeDocs\Elementor;
use WeDevs\WeDocs\Post_Types;
use WeDevs\WeDocs\Services\DocAccess;
use WeDevs\WeDocs\Services\DocTree;
use WeDevs\WeDocs\Services\Upgrader as UpgraderService;
use WeDevs\WeDocs\Stores\FaqStore;
use WeDevs\WeDocs\Upgrader\Upgrader;

/**
 * The services that belong to no other part of weDocs.
 *
 * @since WEDOCS_SINCE
 */
class CoreServiceProvider extends BaseServiceProvider {

    /**
     * Classes this provider binds.
     *
     * @var string[]
     */
    protected $services = [
        Localization::class,
        Blocks::class,
        Widgets::class,
        LegacyServices::class,
        ProGuard::class,
        App::class,
        Post_Types::class,
        Assets::class,
        Upgrader::class,
        Capability::class,
        Elementor::class,
        VendorDashboard::class,
    ];

    /**
     * Bind the services and what each is built from.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register(): void {
        // The order is the order their hooks are added in, which is the order the
        // WeDocs class used to add them: do not sort it.
        $this->share_with_implements_tags( Localization::class );
        $this->share_with_implements_tags( Blocks::class );
        $this->share_with_implements_tags( Widgets::class );
        $this->share_with_implements_tags( LegacyServices::class );
        $this->share_with_implements_tags( ProGuard::class );
        $this->share_with_implements_tags( App::class );

        // LegacyServices starts these.
        $this->share_for_later( Post_Types::class )->addArguments( [ DocTree::class, FaqStore::class ] );
        $this->share_for_later( Assets::class );
        $this->share_for_later( Upgrader::class )->addArgument( UpgraderService::class );
        $this->share_for_later( Capability::class );
        $this->share_for_later( Elementor::class );
        $this->share_for_later( VendorDashboard::class )->addArgument( DocAccess::class );
    }
}
