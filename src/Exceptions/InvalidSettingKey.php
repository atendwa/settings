<?php

declare(strict_types=1);

namespace Atendwa\Settings\Exceptions;

use InvalidArgumentException;

final class InvalidSettingKey extends InvalidArgumentException
{
    public static function for(string $key): self
    {
        return new self("The key [{$key}] must be a group and a name, such as mail:from.");
    }
}
