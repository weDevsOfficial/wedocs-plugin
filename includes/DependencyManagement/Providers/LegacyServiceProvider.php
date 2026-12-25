<?php

namespace WeDevs\WeDocs\DependencyManagement\Providers;

use WeDevs\WeDocs\Ajax;
use WeDevs\WeDocs\DependencyManagement\BaseServiceProvider;
use WeDevs\WeDocs\Services\DocAccess;
use WeDevs\WeDocs\Services\FeedbackMail;
use WeDevs\WeDocs\Services\Promotion;
use WeDevs\WeDocs\Services\Search;
use WeDevs\WeDocs\Services\Voting;

/**
 * The classes written before the container, bound as they are.
 *
 * LegacyServices asks for them on after_setup_theme. A class leaves this list
 * when it is rewritten as a service of another provider.
 *
 * @since WEDOCS_SINCE
 */
class LegacyServiceProvider extends BaseServiceProvider {

    /**
     * Classes this provider binds.
     *
     * @var string[]
     */
    protected $services = [
        \WeDevs\WeDocs\Post_Types::class,
        \WeDevs\WeDocs\Admin::class,
        \WeDevs\WeDocs\Frontend::class,
        Ajax::class,
        \WeDevs\WeDocs\API::class,
        \WeDevs\WeDocs\Assets::class,
        \WeDevs\WeDocs\Admin\Migrate::class,
        \WeDevs\WeDocs\Upgrader\Upgrader::class,
        \WeDevs\WeDocs\Capability::class,
        \WeDevs\WeDocs\Templates\TemplateManager::class,
        \WeDevs\WeDocs\Elementor::class,
        \WeDevs\WeDocs\Dokan\VendorDashboard::class,
    ];

    /**
     * Whether this provider can supply the given class.
     *
     * Answered from the names alone. These classes add their hooks in their
     * constructors and some need Elementor or Dokan, so their files must not
     * be loaded before LegacyServices asks for them.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $alias Class name.
     *
     * @return bool
     */
    public function provides( string $alias ): bool {
        return in_array( $alias, $this->services, true );
    }

    /**
     * Bind the classes.
     *
     * Not shared: each request for one builds a new object, as `new` did.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register(): void {
        foreach ( $this->services as $service ) {
            $definition = $this->getContainer()->add( $service );

            if ( Ajax::class === $service ) {
                $definition->addArguments( [ Voting::class, FeedbackMail::class, Search::class, DocAccess::class, Promotion::class ] );
            }
        }
    }
}
