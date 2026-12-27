<?php

declare(strict_types=1);

use Atendwa\Settings\Facades\Settings;
use Atendwa\Settings\Support\SettingRows;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Schema;
use function Pest\Laravel\artisan;

it('gives the default to service providers that read a setting before the table exists', function (): void {
    expect(config('early.register'))->toBe('default')->and(config('early.boot'))->toBe('default');
});

it('reports nothing when the table does not exist, inside a transaction or not', function (): void {
    Exceptions::fake();
    Schema::drop('settings');
    resolve(SettingRows::class)->forget();

    expect(setting('site:name', 'default'))->toBe('default');

    DB::transaction(function (): void {
        resolve(SettingRows::class)->forget();
        expect(setting('site:name', 'default'))->toBe('default');
    });

    Exceptions::assertNothingReported();
});

it('sees the table as soon as the migrations have run', function (): void {
    artisan('migrate:reset');
    expect(setting('site:name', 'default'))->toBe('default');

    artisan('migrate');
    Settings::define('site:name', 'Canteen');

    expect(setting('site:name', 'default'))->toBe('Canteen');
});

it('gives the default and reports the reason when the database cannot be reached', function (): void {
    Exceptions::fake();
    config()->set('database.connections.away', ['driver' => 'sqlite', 'database' => '/nowhere/at-all.sqlite']);
    config()->set('database.default', 'away');
    resolve(SettingRows::class)->forget();

    expect(setting('site:name', 'default'))->toBe('default')->and(setting('site:name', 'again'))->toBe('again');

    Exceptions::assertReportedCount(1);
});

it('reads from the database when the cache is broken', function (): void {
    Settings::define('site:name', 'Canteen');
    config()->set('cache.stores.broken', ['driver' => 'database', 'table' => 'no_such_table', 'connection' => null]);
    config()->set('settings.cache.store', 'broken');
    resolve(SettingRows::class)->forget();

    expect(setting('site:name'))->toBe('Canteen');
});

it('reads a table that an update of the package has not migrated yet', function (): void {
    Settings::define('site:name', 'Canteen');
    Schema::dropColumns('settings', ['type']);
    Settings::flush();

    expect(setting('site:name'))->toBe('Canteen');
});
