<?php

declare(strict_types=1);

namespace WeDevs\WeDocs\ThirdParty\Packages\League\Container\Argument\Literal;

use WeDevs\WeDocs\ThirdParty\Packages\League\Container\Argument\LiteralArgument;

class StringArgument extends LiteralArgument
{
    public function __construct(string $value)
    {
        parent::__construct($value, LiteralArgument::TYPE_STRING);
    }
}
