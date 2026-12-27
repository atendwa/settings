<?php

declare(strict_types=1);

namespace Atendwa\Settings\Tests\Fixtures;

use Atendwa\Settings\Attributes\Setting;

final readonly class Greeter
{
    public function __construct(#[Setting('site:name', 'Nobody')] public string $name) {}
}
