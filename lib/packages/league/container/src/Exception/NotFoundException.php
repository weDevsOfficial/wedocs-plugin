<?php

declare(strict_types=1);

namespace WeDevs\WeDocs\ThirdParty\Packages\League\Container\Exception;

use WeDevs\WeDocs\ThirdParty\Packages\Psr\Container\NotFoundExceptionInterface;
use InvalidArgumentException;

class NotFoundException extends InvalidArgumentException implements NotFoundExceptionInterface
{
}
