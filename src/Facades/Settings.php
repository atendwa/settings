<?php

declare(strict_types=1);

namespace Atendwa\Settings\Facades;

use Atendwa\Settings\Enums\SettingType;
use Atendwa\Settings\Models\Setting;
use Atendwa\Settings\Settings as Store;
use Illuminate\Support\Facades\Facade;
use Override;

/**
 * @method static mixed get(string $key, mixed $default = null)
 * @method static bool has(string $key)
 * @method static array<string, mixed> group(string $group)
 * @method static Setting set(string $key, mixed $value)
 * @method static Setting define(string $key, mixed $value = null, ?SettingType $type = null, ?string $description = null, bool $encrypted = false)
 * @method static void delete(string $key)
 * @method static void flush()
 *
 * @see Store
 */
final class Settings extends Facade
{
    protected static $cached = false;

    #[Override]
    protected static function getFacadeAccessor(): string
    {
        return Store::class;
    }
}
