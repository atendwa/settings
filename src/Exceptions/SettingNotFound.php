<?php

declare(strict_types=1);

namespace Atendwa\Settings\Exceptions;

use RuntimeException;

final class SettingNotFound extends RuntimeException
{
    public static function for(string $key): self
    {
        return new self("There is no setting [{$key}]. Create it with Settings::define() first.");
    }
}
