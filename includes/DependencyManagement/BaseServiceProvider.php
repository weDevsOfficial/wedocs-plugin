<?php

namespace WeDevs\WeDocs\DependencyManagement;

use WeDevs\WeDocs\ThirdParty\Packages\League\Container\Definition\DefinitionInterface;
use WeDevs\WeDocs\ThirdParty\Packages\League\Container\ServiceProvider\AbstractServiceProvider;

/**
 * Base of every weDocs service provider.
 *
 * A provider lists its classes in $services. Each one is bound as a shared
 * service and tagged with every interface it implements, so that all services
 * of one kind (Hookable, for example) can be fetched from the container by
 * that interface.
 *
 * @since WEDOCS_SINCE
 */
abstract class BaseServiceProvider extends AbstractServiceProvider {

    /**
     * Classes this provider binds.
     *
     * @var string[]
     */
    protected $services = [];

    /**
     * Whether this provider can supply the given class or interface.
     *
     * Read from the class list, so the container gets the right answer
     * before register() has run.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $alias Class or interface name.
     *
     * @return bool
     */
    public function provides( string $alias ): bool {
        if ( in_array( $alias, $this->services, true ) ) {
            return true;
        }

        foreach ( $this->services as $service ) {
            if ( isset( class_implements( $service )[ $alias ] ) ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Bind the provider's services.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register(): void {
        foreach ( $this->services as $service ) {
            $this->share_with_implements_tags( $service );
        }
    }

    /**
     * Bind a class as a shared service, tagged with the interfaces it implements.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $id Class name.
     *
     * @return DefinitionInterface
     */
    protected function share_with_implements_tags( string $id ): DefinitionInterface {
        $definition = $this->getContainer()->addShared( $id );

        foreach ( class_implements( $id ) as $interface ) {
            $definition->addTag( $interface );
        }

        return $definition;
    }

    /**
     * Bind a class as a shared service that Plugin::boot() does not start.
     *
     * Without the tags: boot() goes by the one of Hookable. LegacyServices
     * starts the class later, and only on the requests that need it.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $id Class name.
     *
     * @return DefinitionInterface
     */
    protected function share_for_later( string $id ): DefinitionInterface {
        return $this->getContainer()->addShared( $id );
    }
}
