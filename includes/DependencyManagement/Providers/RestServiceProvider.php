<?php

namespace WeDevs\WeDocs\DependencyManagement\Providers;

use WeDevs\WeDocs\Ajax;
use WeDevs\WeDocs\API;
use WeDevs\WeDocs\DependencyManagement\BaseServiceProvider;
use WeDevs\WeDocs\REST\AiController;
use WeDevs\WeDocs\REST\AiSummaryController;
use WeDevs\WeDocs\REST\AnalyticsController;
use WeDevs\WeDocs\REST\DocsController;
use WeDevs\WeDocs\REST\DocTrashController;
use WeDevs\WeDocs\REST\FaqGroupsController;
use WeDevs\WeDocs\REST\FaqsController;
use WeDevs\WeDocs\REST\FeedbackController;
use WeDevs\WeDocs\REST\IconsController;
use WeDevs\WeDocs\REST\Manager;
use WeDevs\WeDocs\REST\MigrationController;
use WeDevs\WeDocs\REST\PromotionController;
use WeDevs\WeDocs\REST\SearchController;
use WeDevs\WeDocs\REST\SettingsController;
use WeDevs\WeDocs\REST\ShortcodePagesController;
use WeDevs\WeDocs\REST\UpgraderController;
use WeDevs\WeDocs\Services\Ai\DocWriter;
use WeDevs\WeDocs\Services\Ai\Images;
use WeDevs\WeDocs\Services\Ai\Models;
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
use WeDevs\WeDocs\Services\Search;
use WeDevs\WeDocs\Services\Settings;
use WeDevs\WeDocs\Services\ShortcodePages;
use WeDevs\WeDocs\Services\Upgrader;
use WeDevs\WeDocs\Services\Voting;

/**
 * The REST controllers of `wedocs/v1` and the manager that registers them, and
 * the older ways to ask weDocs: `wp/v2/docs` and admin-ajax.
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
        DocTrashController::class,
        SettingsController::class,
        UpgraderController::class,
        PromotionController::class,
        FeedbackController::class,
        SearchController::class,
        AnalyticsController::class,
        AiController::class,
        AiSummaryController::class,
        FaqGroupsController::class,
        FaqsController::class,
        MigrationController::class,
        IconsController::class,
        ShortcodePagesController::class,
        Ajax::class,
        API::class,
        API\API::class,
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
        $this->share_with_implements_tags( DocsController::class )->addArguments( [ DocTree::class, DocTrash::class, DocVisibility::class, DocAccess::class ] );
        $this->share_with_implements_tags( DocTrashController::class )->addArgument( DocTrash::class );
        $this->share_with_implements_tags( SettingsController::class )->addArgument( Settings::class );
        $this->share_with_implements_tags( UpgraderController::class )->addArgument( Upgrader::class );
        $this->share_with_implements_tags( PromotionController::class )->addArgument( Promotion::class );
        $this->share_with_implements_tags( FeedbackController::class )->addArguments( [ Voting::class, FeedbackMail::class ] );
        $this->share_with_implements_tags( SearchController::class )->addArguments( [ Search::class, Analytics::class ] );
        $this->share_with_implements_tags( AnalyticsController::class )->addArguments( [ Analytics::class, DocAccess::class ] );
        $this->share_with_implements_tags( AiController::class )->addArguments( [ DocWriter::class, Models::class, Images::class ] );
        $this->share_with_implements_tags( AiSummaryController::class )->addArgument( Summary::class );
        $this->share_with_implements_tags( FaqGroupsController::class )->addArgument( Faqs::class );
        $this->share_with_implements_tags( FaqsController::class )->addArgument( Faqs::class );
        $this->share_with_implements_tags( IconsController::class )->addArgument( DocAccess::class );
        $this->share_with_implements_tags( ShortcodePagesController::class )->addArguments( [ ShortcodePages::class, Settings::class ] );
        $this->share_with_implements_tags( MigrationController::class )->addArgument( Migration::class );

        // LegacyServices starts these: what weDocs has outside of its own namespace.
        $this->share_for_later( Ajax::class )->addArguments( [ Voting::class, FeedbackMail::class, Search::class, DocAccess::class, Promotion::class ] );
        $this->share_for_later( API::class )->addArguments( [ API\API::class, DocVisibility::class ] );
        $this->share_for_later( API\API::class );
    }
}
