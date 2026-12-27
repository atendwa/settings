<?php

declare(strict_types=1);

namespace Atendwa\Settings\Tests\Fixtures;

use Illuminate\Support\ServiceProvider;
use Override;

final class EarlyReader extends ServiceProvider
{
    #[Override]
    public function register(): void
    {
        config()->set('early.register', setting('site:name', 'default'));
    }

    public function boot(): void
    {
        config()->set('early.boot', setting('site:name', 'default'));
    }
}
