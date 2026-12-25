<?php

declare(strict_types=1);

namespace WeDevs\WeDocs\ThirdParty\Packages\League\Container\ServiceProvider;

use IteratorAggregate;
use WeDevs\WeDocs\ThirdParty\Packages\League\Container\ContainerAwareInterface;

interface ServiceProviderAggregateInterface extends ContainerAwareInterface, IteratorAggregate
{
    public function add(ServiceProviderInterface $provider): ServiceProviderAggregateInterface;
    public function provides(string $id): bool;
    public function register(string $service): void;
}
