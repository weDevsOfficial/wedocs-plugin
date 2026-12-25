<?php

namespace WeDevs\WeDocs\DependencyManagement\Providers;

use WeDevs\WeDocs\DependencyManagement\BaseServiceProvider;
use WeDevs\WeDocs\Services\Analytics;
use WeDevs\WeDocs\Services\DocAccess;
use WeDevs\WeDocs\Services\DocTrash;
use WeDevs\WeDocs\Services\DocTree;
use WeDevs\WeDocs\Services\DocVisibility;
use WeDevs\WeDocs\Services\FeedbackMail;
use WeDevs\WeDocs\Services\Promotion;
use WeDevs\WeDocs\Services\RateLimiter;
use WeDevs\WeDocs\Services\Search;
use WeDevs\WeDocs\Services\Settings;
use WeDevs\WeDocs\Services\Upgrader;
use WeDevs\WeDocs\Services\Voting;
use WeDevs\WeDocs\Settings\SettingsFields;
use WeDevs\WeDocs\Stores\AnalyticsStore;
use WeDevs\WeDocs\Stores\DocStore;
use WeDevs\WeDocs\Stores\FeedbackStore;
use WeDevs\WeDocs\Stores\HousekeepingStore;
use WeDevs\WeDocs\Stores\SearchStore;
use WeDevs\WeDocs\Stores\SettingsStore;
use WeDevs\WeDocs\Stores\WidgetStore;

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
        FeedbackStore::class,
        AnalyticsStore::class,
        SearchStore::class,
        WidgetStore::class,
        DocAccess::class,
        Voting::class,
        FeedbackMail::class,
        Search::class,
        Analytics::class,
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

        $this->share_with_implements_tags( FeedbackStore::class );
        $this->share_with_implements_tags( AnalyticsStore::class );
        $this->share_with_implements_tags( SearchStore::class );
        $this->share_with_implements_tags( WidgetStore::class );
        $this->share_with_implements_tags( DocAccess::class )->addArgument( DocStore::class );
        $this->share_with_implements_tags( Voting::class )->addArguments( [ FeedbackStore::class, DocStore::class, DocVisibility::class, DocAccess::class, RateLimiter::class ] );
        $this->share_with_implements_tags( FeedbackMail::class )->addArguments( [ FeedbackStore::class, WidgetStore::class, RateLimiter::class ] );
        $this->share_with_implements_tags( Search::class )->addArguments( [ SearchStore::class, DocStore::class, WidgetStore::class, DocVisibility::class, DocAccess::class, RateLimiter::class ] );
        $this->share_with_implements_tags( Analytics::class )->addArguments( [ AnalyticsStore::class, FeedbackStore::class, DocStore::class, SearchStore::class ] );
    }
}
