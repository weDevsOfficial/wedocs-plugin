<?php

namespace WeDevs\WeDocs\DependencyManagement\Providers;

use WeDevs\WeDocs\DependencyManagement\BaseServiceProvider;
use WeDevs\WeDocs\Frontend\DocPageBlock;
use WeDevs\WeDocs\Frontend\DocsGridBlock;
use WeDevs\WeDocs\Frontend;
use WeDevs\WeDocs\Frontend\MarkdownPages;
use WeDevs\WeDocs\Frontend\PageFrame;
use WeDevs\WeDocs\Frontend\Prerender;
use WeDevs\WeDocs\Frontend\Renderer;
use WeDevs\WeDocs\Services\Analytics;
use WeDevs\WeDocs\Services\DocAccess;
use WeDevs\WeDocs\Services\DocsHome;
use WeDevs\WeDocs\Services\DocTemplates;
use WeDevs\WeDocs\Services\DocVisibility;
use WeDevs\WeDocs\Services\Search;
use WeDevs\WeDocs\Services\Settings;
use WeDevs\WeDocs\Services\SingleDoc;
use WeDevs\WeDocs\Services\Voting;
use WeDevs\WeDocs\Shortcode;
use WeDevs\WeDocs\Stores\DocListStore;
use WeDevs\WeDocs\Stores\DocStore;
use WeDevs\WeDocs\Stores\TemplateStore;
use WeDevs\WeDocs\Templates\TemplateManager;
use WeDevs\WeDocs\Theme_Support;
use WeDevs\WeDocs\Templates\SiteTemplates;

/**
 * The site frontend: what its parts show, and the renderer that prints them.
 *
 * @since WEDOCS_SINCE
 */
class FrontendServiceProvider extends BaseServiceProvider {

    /**
     * Classes this provider binds.
     *
     * @var string[]
     */
    protected $services = [
        DocListStore::class,
        DocsHome::class,
        DocTemplates::class,
        SingleDoc::class,
        Renderer::class,
        Prerender::class,
        MarkdownPages::class,
        DocsGridBlock::class,
        Frontend::class,
        Shortcode::class,
        Theme_Support::class,
        TemplateManager::class,
        DocPageBlock::class,
        SiteTemplates::class,
        PageFrame::class,
    ];

    /**
     * Bind the services and what each is built from.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register(): void {
        $this->share_with_implements_tags( DocListStore::class );
        $this->share_with_implements_tags( DocsHome::class )->addArguments( [ DocListStore::class, DocAccess::class, DocStore::class ] );
        $this->share_with_implements_tags( DocTemplates::class )->addArgument( Settings::class );
        $this->share_with_implements_tags( SingleDoc::class )->addArguments( [ DocListStore::class, DocsHome::class ] );
        $this->share_with_implements_tags( Renderer::class )->addArguments( [ DocsHome::class, Voting::class, DocTemplates::class ] );
        $this->share_with_implements_tags( DocsGridBlock::class );
        $this->share_with_implements_tags( DocPageBlock::class )->addArguments( [ DocTemplates::class, Renderer::class ] );
        $this->share_with_implements_tags( SiteTemplates::class );
        $this->share_with_implements_tags( PageFrame::class )->addArgument( DocTemplates::class );
        $this->share_with_implements_tags( Prerender::class )->addArgument( Analytics::class );
        $this->share_with_implements_tags( MarkdownPages::class )->addArguments( [ DocAccess::class, DocVisibility::class, SingleDoc::class, DocsHome::class, Analytics::class ] );

        // LegacyServices starts the first and the last, and Frontend the two between.
        $this->share_for_later( Frontend::class )->addArguments( [ Shortcode::class, Theme_Support::class, DocAccess::class, Search::class ] );
        $this->share_for_later( Shortcode::class );
        $this->share_for_later( Theme_Support::class );
        $this->share_for_later( TemplateManager::class )->addArgument( TemplateStore::class );
    }
}
