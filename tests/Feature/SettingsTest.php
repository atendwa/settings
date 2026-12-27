<?php

declare(strict_types=1);

use Atendwa\Settings\Enums\SettingType;
use Atendwa\Settings\Events\SettingCreated;
use Atendwa\Settings\Events\SettingUpdated;
use Atendwa\Settings\Exceptions\InvalidSettingKey;
use Atendwa\Settings\Exceptions\SettingNotFound;
use Atendwa\Settings\Facades\Settings;
use Atendwa\Settings\Models\Setting;
use Atendwa\Settings\Support\SettingRows;
use Atendwa\Settings\Tests\Fixtures\Greeter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Validation\ValidationException;

it('gives a value back in the type it was defined with', function (mixed $value, SettingType $type): void {
    $setting = Settings::define('shop:value', $value);

    expect($setting->type)->toBe($type)->and(setting('shop:value'))->toBe($value)->and($setting->refresh()->data)->toBe($value);
})->with([
    'a string' => ['Canteen', SettingType::String],
    'an empty string' => ['', SettingType::String],
    'the longest string' => [str_repeat('é', 255), SettingType::String],
    'a longer text' => [str_repeat('é', 256), SettingType::Text],
    'a text of two lines' => ["One\nTwo", SettingType::Text],
    'a number' => [42, SettingType::Integer],
    'zero' => [0, SettingType::Integer],
    'a decimal' => [2.5, SettingType::Decimal],
    'true' => [true, SettingType::Boolean],
    'false' => [false, SettingType::Boolean],
    'a list' => [['a', 'b'], SettingType::Array],
    'a map' => [['monday' => ['open' => true]], SettingType::Array],
]);

it('gives the default only when there is no value', function (): void {
    Settings::define('shop:empty');
    Settings::define('shop:closed', false);

    expect(setting('shop:empty', 'default'))->toBe('default')
        ->and(setting('shop:missing', 'default'))->toBe('default')
        ->and(setting('shop:closed', true))->toBeFalse()
        ->and(setting('shop:missing'))->toBeNull()
        ->and(Settings::has('shop:empty'))->toBeTrue()
        ->and(Settings::has('shop:missing'))->toBeFalse();
});

it('leaves a setting that exists as people changed it', function (): void {
    Settings::define('shop:name', 'Canteen', description: 'On the receipt');
    Settings::set('shop:name', 'Bistro');
    Settings::define('shop:name', 'Canteen');

    expect(setting('shop:name'))->toBe('Bistro')->and(Setting::query()->count())->toBe(1);
});

it('refuses a value of the wrong type and keeps the old one', function (SettingType $type, mixed $good, mixed $bad): void {
    Settings::define('shop:value', $good, $type);

    expect(fn (): Setting => Settings::set('shop:value', $bad))->toThrow(ValidationException::class)
        ->and(setting('shop:value'))->toBe($good);
})->with([
    [SettingType::String, 'a', str_repeat('a', 256)],
    [SettingType::Text, 'a', str_repeat('a', 8001)],
    [SettingType::Integer, 1, 1.5],
    [SettingType::Decimal, 1.5, 'much'],
    [SettingType::Boolean, true, 'perhaps'],
    [SettingType::Array, ['a'], 'a'],
    [SettingType::Date, '2026-12-27', '27-12-2026'],
    [SettingType::Time, '17:00', '25:00'],
    [SettingType::Color, '#ff0000', 'red'],
]);

it('refuses a key that is not a group and a name', function (string $key): void {
    expect(fn (): Setting => Settings::define($key, 'a'))->toThrow(InvalidSettingKey::class);
})->with(['name', 'shop:', ':name', 'shop:a:b', 'shop:my name', '']);

it('does not make a setting out of a mistake in a key', function (): void {
    expect(fn (): Setting => Settings::set('shop:nmae', 'a'))->toThrow(SettingNotFound::class, 'shop:nmae')
        ->and(fn () => Settings::delete('shop:nmae'))->toThrow(SettingNotFound::class);
});

it('gives a group by name, without groups that only start the same', function (): void {
    Settings::define('mail:from', 'a@example.com');
    Settings::define('mail:enabled', true);
    Settings::define('mailing:list', 'b');

    expect(Settings::group('mail'))->toBe(['from' => 'a@example.com', 'enabled' => true])->and(Settings::group('none'))->toBe([]);
});

it('deletes a setting', function (): void {
    Settings::define('shop:name', 'Canteen');
    Settings::delete('shop:name');

    expect(setting('shop:name', 'default'))->toBe('default');
});

it('stores a secret encrypted in the table and in the cache, and never prints it', function (): void {
    $setting = Settings::define('mail:password', 'open-sesame', encrypted: true);

    expect(setting('mail:password'))->toBe('open-sesame')
        ->and(json_encode(DB::table('settings')->get()))->not->toContain('open-sesame')
        ->and(json_encode(Cache::get('atendwa-settings::memory::settings')))->toContain('mail:password')->not->toContain('open-sesame')
        ->and($setting->toJson())->not->toContain('encrypted_value')
        ->and($setting->display())->toBe('Hidden');
});

it('gives the default for a secret of another key, which can then be replaced', function (): void {
    Settings::define('mail:password', 'open-sesame', encrypted: true);
    DB::table('settings')->update(['encrypted_value' => 'not-ours']);
    Settings::flush();
    Exceptions::fake();

    expect(setting('mail:password', 'default'))->toBe('default');
    Exceptions::assertReportedCount(1);

    Settings::set('mail:password', 'new');
    expect(setting('mail:password'))->toBe('new');
});

it('asks the database once, and not at all when the cache has it', function (): void {
    Settings::define('shop:name', 'Canteen');
    setting('shop:name');
    resolve(SettingRows::class)->forget();
    DB::enableQueryLog();

    expect([setting('shop:name'), setting('shop:other')])->toBe(['Canteen', null])->and(DB::getQueryLog())->toBe([]);
});

it('works without the cache', function (): void {
    config()->set('settings.cache.seconds', 0);
    Settings::define('shop:name', 'Canteen');

    expect(setting('shop:name'))->toBe('Canteen')->and(Cache::get('atendwa-settings::memory::settings'))->toBeNull();
});

it('keeps a change that is rolled back out of the cache', function (): void {
    Settings::define('shop:name', 'Canteen');
    setting('shop:name');

    DB::beginTransaction();
    Settings::set('shop:name', 'Bistro');
    expect(setting('shop:name'))->toBe('Bistro')
        ->and(data_get(Cache::get('atendwa-settings::memory::settings'), ['shop:name', 'value']))->toBe('Canteen');
    DB::rollBack();

    expect(setting('shop:name'))->toBe('Canteen');
});

it('shows a change to the next request once it is committed', function (): void {
    Settings::define('shop:name', 'Canteen');
    setting('shop:name');

    DB::transaction(fn (): Setting => Settings::set('shop:name', 'Bistro'));
    app()->forgetScopedInstances();

    expect(setting('shop:name'))->toBe('Bistro');
});

it('tells when a setting is made or changed, but not when it stays the same', function (): void {
    Event::fake([SettingCreated::class, SettingUpdated::class]);

    Settings::define('shop:name', 'Canteen');
    Settings::set('shop:name', 'Canteen');
    Event::assertDispatchedTimes(SettingCreated::class, 1);
    Event::assertNotDispatched(SettingUpdated::class);

    Settings::set('shop:name', 'Bistro');
    Event::assertDispatched(fn (SettingUpdated $event): bool => $event->setting->data === 'Bistro');
});

it('is given to a constructor', function (): void {
    expect(app(Greeter::class)->name)->toBe('Nobody');

    Settings::define('site:name', 'Ann');
    expect(app(Greeter::class)->name)->toBe('Ann');
});
