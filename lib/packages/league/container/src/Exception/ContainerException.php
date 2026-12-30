<?php

declare(strict_types=1);

namespace WeDevs\WeDocs\ThirdParty\Packages\League\Container\Exception;

use WeDevs\WeDocs\ThirdParty\Packages\Psr\Container\ContainerExceptionInterface;
use RuntimeException;

class ContainerException extends RuntimeException implements ContainerExceptionInterface
{
}
