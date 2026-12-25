<?php

namespace WeDevs\WeDocs\DependencyManagement\Providers;

use WeDevs\WeDocs\Admin\App;
use WeDevs\WeDocs\Core\Blocks;
use WeDevs\WeDocs\Core\LegacyServices;
use WeDevs\WeDocs\Core\Localization;
use WeDevs\WeDocs\Core\ProGuard;
use WeDevs\WeDocs\Core\Widgets;
use WeDevs\WeDocs\DependencyManagement\BaseServiceProvider;

/**
 * The services weDocs starts on every request.
 *
 * @since WEDOCS_SINCE
 */
class CoreServiceProvider extends BaseServiceProvider {

    /**
     * Classes this provider binds.
     *
     * The order is the order their hooks are added in, which is the order the
     * WeDocs class used to add them: do not sort it.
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
    ];
}
