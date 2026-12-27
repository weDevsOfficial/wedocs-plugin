<?php

namespace WeDevs\WeDocs\DependencyManagement\Providers;

use WeDevs\WeDocs\DependencyManagement\BaseServiceProvider;
use WeDevs\WeDocs\Services\Ai\Anthropic;
use WeDevs\WeDocs\Services\Ai\Client;
use WeDevs\WeDocs\Services\Ai\DocWriter;
use WeDevs\WeDocs\Services\Ai\Google;
use WeDevs\WeDocs\Services\Ai\Images;
use WeDevs\WeDocs\Services\Ai\Models;
use WeDevs\WeDocs\Services\Ai\OpenAi;
use WeDevs\WeDocs\Services\Ai\Summary;
use WeDevs\WeDocs\Services\Analytics;
use WeDevs\WeDocs\Services\DocAccess;
use WeDevs\WeDocs\Services\DocTrash;
use WeDevs\WeDocs\Services\DocTree;
use WeDevs\WeDocs\Services\DocVisibility;
use WeDevs\WeDocs\Services\Faqs;
use WeDevs\WeDocs\Services\FeedbackMail;
use WeDevs\WeDocs\Services\Migration;
use WeDevs\WeDocs\Services\Promotion;
use WeDevs\WeDocs\Services\RateLimiter;
use WeDevs\WeDocs\Services\Search;
use WeDevs\WeDocs\Services\SearchExcerpt;
use WeDevs\WeDocs\Services\Settings;
use WeDevs\WeDocs\Services\ShortcodePages;
use WeDevs\WeDocs\Services\Upgrader;
use WeDevs\WeDocs\Services\Voting;
use WeDevs\WeDocs\Settings\SettingsFields;
use WeDevs\WeDocs\Stores\AiModelStore;
use WeDevs\WeDocs\Stores\AiSummaryStore;
use WeDevs\WeDocs\Stores\AnalyticsStore;
use WeDevs\WeDocs\Stores\DocStore;
use WeDevs\WeDocs\Stores\FaqStore;
use WeDevs\WeDocs\Stores\FeedbackStore;
use WeDevs\WeDocs\Stores\HousekeepingStore;
use WeDevs\WeDocs\Stores\MigrationStore;
use WeDevs\WeDocs\Stores\PageStore;
use WeDevs\WeDocs\Stores\SearchStore;
use WeDevs\WeDocs\Stores\SettingsStore;
use WeDevs\WeDocs\Stores\StatsStore;
use WeDevs\WeDocs\Stores\TemplateStore;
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
        StatsStore::class,
        SearchStore::class,
        WidgetStore::class,
        PageStore::class,
        ShortcodePages::class,
        DocAccess::class,
        Voting::class,
        FeedbackMail::class,
        Search::class,
        SearchExcerpt::class,
        Analytics::class,
        AiModelStore::class,
        AiSummaryStore::class,
        OpenAi::class,
        Anthropic::class,
        Google::class,
        Client::class,
        Models::class,
        Images::class,
        DocWriter::class,
        Summary::class,
        FaqStore::class,
        Faqs::class,
        MigrationStore::class,
        Migration::class,
        TemplateStore::class,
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
        $this->share_with_implements_tags( DocTree::class )->addArguments( [ DocStore::class, DocAccess::class ] );
        $this->share_with_implements_tags( DocVisibility::class )->addArguments( [ DocStore::class, DocAccess::class ] );
        $this->share_with_implements_tags( DocTrash::class )->addArgument( DocStore::class );
        $this->share_with_implements_tags( RateLimiter::class )->addArgument( HousekeepingStore::class );
        $this->share_with_implements_tags( SettingsStore::class );
        $this->share_with_implements_tags( SettingsFields::class );
        $this->share_with_implements_tags( Settings::class )->addArguments( [ SettingsStore::class, SettingsFields::class ] );
        $this->share_with_implements_tags( HousekeepingStore::class );
        $this->share_with_implements_tags( Upgrader::class )->addArgument( HousekeepingStore::class );
        $this->share_with_implements_tags( Promotion::class )->addArgument( HousekeepingStore::class );

        $this->share_with_implements_tags( FeedbackStore::class );
        $this->share_with_implements_tags( AnalyticsStore::class );
        $this->share_with_implements_tags( StatsStore::class );
        $this->share_with_implements_tags( SearchStore::class );
        $this->share_with_implements_tags( WidgetStore::class );
        $this->share_with_implements_tags( PageStore::class );
        $this->share_with_implements_tags( ShortcodePages::class )->addArgument( PageStore::class );
        $this->share_with_implements_tags( DocAccess::class )->addArgument( DocStore::class );
        $this->share_with_implements_tags( Voting::class )->addArguments( [ FeedbackStore::class, DocStore::class, DocVisibility::class, DocAccess::class, RateLimiter::class ] );
        $this->share_with_implements_tags( FeedbackMail::class )->addArguments( [ FeedbackStore::class, WidgetStore::class, RateLimiter::class ] );
        $this->share_with_implements_tags( SearchExcerpt::class )->addArgument( DocStore::class );
        $this->share_with_implements_tags( Search::class )->addArguments( [ SearchStore::class, DocStore::class, WidgetStore::class, DocVisibility::class, DocAccess::class, RateLimiter::class, SearchExcerpt::class ] );
        $this->share_with_implements_tags( Analytics::class )->addArguments( [ AnalyticsStore::class, StatsStore::class, FeedbackStore::class, DocStore::class, SearchStore::class, DocAccess::class, RateLimiter::class ] );
        $this->share_with_implements_tags( AiModelStore::class );
        $this->share_with_implements_tags( AiSummaryStore::class );
        $this->share_with_implements_tags( OpenAi::class );
        $this->share_with_implements_tags( Anthropic::class );
        $this->share_with_implements_tags( Google::class );
        $this->share_with_implements_tags( Client::class )->addArguments( [ SettingsStore::class, RateLimiter::class, OpenAi::class, Anthropic::class, Google::class ] );
        $this->share_with_implements_tags( Models::class )->addArguments( [ Client::class, AiModelStore::class, RateLimiter::class ] );
        $this->share_with_implements_tags( Images::class )->addArgument( SettingsStore::class );
        $this->share_with_implements_tags( DocWriter::class )->addArguments( [ Client::class, Images::class ] );
        $this->share_with_implements_tags( Summary::class )->addArguments( [ AiSummaryStore::class, DocVisibility::class, Client::class, RateLimiter::class ] );

        $this->share_with_implements_tags( FaqStore::class );
        $this->share_with_implements_tags( Faqs::class )->addArgument( FaqStore::class );
        $this->share_with_implements_tags( MigrationStore::class );
        $this->share_with_implements_tags( Migration::class )->addArgument( MigrationStore::class );
        $this->share_with_implements_tags( TemplateStore::class );
    }
}
