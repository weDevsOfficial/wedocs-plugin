<?php

namespace WeDevs\WeDocs\DependencyManagement\Providers;

use WeDevs\WeDocs\DependencyManagement\BaseServiceProvider;
use WeDevs\WeDocs\Services\DocTrash;
use WeDevs\WeDocs\Services\DocTree;
use WeDevs\WeDocs\Services\DocVisibility;
use WeDevs\WeDocs\Services\RateLimiter;
use WeDevs\WeDocs\Stores\DocStore;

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
    }
}
