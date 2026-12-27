<?php

declare(strict_types=1);

namespace Atendwa\Settings\Tests\Fixtures;

use Atendwa\Settings\Models\Setting;
use Illuminate\Database\Eloquent\SoftDeletes;

final class AuditedSetting extends Setting
{
    use SoftDeletes;
}
