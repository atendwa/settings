<?php

declare(strict_types=1);

namespace Atendwa\Settings\Providers;

use Atendwa\Settings\Console\Commands\SetSettingCommand;
use Atendwa\Settings\Console\Commands\ShowSettingsCommand;
use Atendwa\Settings\Support\SettingRows;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Database\Events\TransactionRolledBack;
use Illuminate\Support\ServiceProvider;
use Override;

final class SettingsServiceProvider extends ServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../../config/settings.php', 'settings');

        $this->app->scoped(SettingRows::class);
    }

    public function boot(Dispatcher $events, Gate $gate): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../../database/migrations');

        $gate->define('manageSettings', fn (mixed $user = null): bool => $this->app->isLocal());

        $events->listen(MigrationsEnded::class, fn () => $this->app->make(SettingRows::class)->forgetEverywhere());
        $events->listen(TransactionRolledBack::class, fn () => $this->app->make(SettingRows::class)->forget());

        when($this->app->runningInConsole(), $this->registerForConsole(...));
    }

    private function registerForConsole(): void
    {
        $this->publishes([
            __DIR__ . '/../../config/settings.php' => $this->app->configPath('settings.php'),
        ], 'settings-config');

        $this->commands([ShowSettingsCommand::class, SetSettingCommand::class]);
    }
}
