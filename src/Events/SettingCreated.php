<?php

declare(strict_types=1);

namespace Atendwa\Settings\Events;

use Atendwa\Settings\Models\Setting;

final readonly class SettingCreated
{
    public function __construct(public Setting $setting) {}
}
