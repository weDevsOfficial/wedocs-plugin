<?php

namespace WeDevs\WeDocs\DependencyManagement\Providers;

use WeDevs\WeDocs\DependencyManagement\BaseServiceProvider;
use WeDevs\WeDocs\REST\DocsController;
use WeDevs\WeDocs\REST\Manager;
use WeDevs\WeDocs\REST\PromotionController;
use WeDevs\WeDocs\REST\SettingsController;
use WeDevs\WeDocs\REST\UpgraderController;
use WeDevs\WeDocs\Services\DocTrash;
use WeDevs\WeDocs\Services\DocTree;
use WeDevs\WeDocs\Services\DocVisibility;
use WeDevs\WeDocs\Services\Promotion;
use WeDevs\WeDocs\Services\Settings;
use WeDevs\WeDocs\Services\Upgrader;

/**
 * The REST controllers of `wedocs/v1` and the manager that registers them.
 *
 * Every controller of weDocs is listed here. The container answers a request
 * for all RestRoute services with the ones already bound, and this provider is
 * bound as soon as weDocs starts, so a controller in another provider would be
 * missed; code outside weDocs adds its own with `wedocs_rest_controllers`.
 *
 * @since WEDOCS_SINCE
 */
class RestServiceProvider extends BaseServiceProvider {

    /**
     * Classes this provider binds.
     *
     * @var string[]
     */
    protected $services = [
        Manager::class,
        DocsController::class,
        SettingsController::class,
        UpgraderController::class,
        PromotionController::class,
    ];

    /**
     * Bind the services and what each is built from.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register(): void {
        $this->share_with_implements_tags( Manager::class );
        $this->share_with_implements_tags( DocsController::class )->addArguments( [ DocTree::class, DocTrash::class, DocVisibility::class ] );
        $this->share_with_implements_tags( SettingsController::class )->addArgument( Settings::class );
        $this->share_with_implements_tags( UpgraderController::class )->addArgument( Upgrader::class );
        $this->share_with_implements_tags( PromotionController::class )->addArgument( Promotion::class );
    }
}
