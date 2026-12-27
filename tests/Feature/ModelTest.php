<?php

declare(strict_types=1);

use Atendwa\Settings\Enums\SettingType;
use Atendwa\Settings\Facades\Settings;
use Atendwa\Settings\Models\Setting;
use Atendwa\Settings\Tests\Fixtures\AuditedSetting;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

function plainRow(string $key, string $value): void
{
    [$group, $name] = explode(':', $key);

    DB::table('settings')->insert(['key' => $key, 'group' => $group, 'name' => $name, 'value' => $value]);
    Settings::flush();
}

it('uses the model of the application, with its own rules', function (): void {
    Schema::table('settings', fn (Blueprint $table) => $table->softDeletes());
    config()->set('settings.model', AuditedSetting::class);

    expect(Settings::define('shop:name', 'Canteen'))->toBeInstanceOf(AuditedSetting::class)
        ->and(Settings::set('shop:name', 'Bistro'))->toBeInstanceOf(AuditedSetting::class);

    Settings::delete('shop:name');

    expect(setting('shop:name', 'default'))->toBe('default')->and(DB::table('settings')->count())->toBe(1);
});

it('keeps to its own model when the config names something else', function (): void {
    config()->set('settings.model', stdClass::class);

    expect(Settings::define('shop:name', 'Canteen')::class)->toBe(Setting::class);
});

it('remembers nothing it read before the models work', function (): void {
    plainRow('shop:name', 'Canteen');
    Model::unsetConnectionResolver();

    expect(setting('shop:name'))->toBe('Canteen');

    Model::setConnectionResolver(resolve(DatabaseManager::class));
    DB::table('settings')->update(['value' => 'Bistro']);

    expect(setting('shop:name'))->toBe('Bistro');
});

it('gives settings that were plain text the type of the code, and keeps what people chose', function (string $stored, mixed $default, mixed $value): void {
    plainRow('shop:value', $stored);

    expect(setting('shop:value'))->toBe($stored);

    Settings::define('shop:value', $default, description: 'New');

    expect(setting('shop:value'))->toBe($value)->and(Settings::query()->sole()->description)->toBe('New');
})->with([
    ['0', true, false],
    ['1', false, true],
    ['72', 80, 72],
    ['5', 2.5, 5.0],
    ['["a"]', [], ['a']],
    ['17:00', '18:00', '17:00'],
]);

it('refuses a new type that the value does not fit', function (SettingType $type): void {
    plainRow('shop:value', 'much');

    expect(fn (): Setting => Settings::define('shop:value', type: $type))->toThrow(ValidationException::class)
        ->and(setting('shop:value'))->toBe('much');
})->with([SettingType::Integer, SettingType::Array]);

it('keeps a secret a secret when its type changes', function (): void {
    Settings::define('mpesa:code', '600000', encrypted: true);
    Settings::define('mpesa:code', 0);

    expect(setting('mpesa:code'))->toBe(600000)->and(DB::table('settings')->value('value'))->toBeNull();
});

it('leaves the type alone when the code does not say one', function (): void {
    Settings::define('shop:size', 5);
    Settings::define('shop:size');

    expect(setting('shop:size'))->toBe(5);
});

it('defines a group at once', function (): void {
    Settings::defineGroup('mpesa', ['code' => '600000', 'pass_key' => ''], encrypted: true);

    expect(Settings::group('mpesa'))->toBe(['code' => '600000', 'pass_key' => null])
        ->and(Settings::query()->firstWhere('name', 'pass_key')?->display())->toBe('Not set')
        ->and(Settings::query()->firstWhere('name', 'code')?->display())->toBe('Hidden');
});

it('gives one type for certain, whatever is stored', function (): void {
    plainRow('old:width', '72');
    plainRow('old:enabled', '1');
    plainRow('old:word', 'much');
    Settings::define('shop:days', ['mon']);

    expect(Settings::integer('old:width'))->toBe(72)
        ->and(Settings::integer('old:word', 3))->toBe(3)
        ->and(Settings::float('old:width'))->toBe(72.0)
        ->and(Settings::float('old:word', 1.5))->toBe(1.5)
        ->and(Settings::boolean('old:enabled'))->toBeTrue()
        ->and(Settings::boolean('old:word', true))->toBeTrue()
        ->and(Settings::boolean('no:key', true))->toBeTrue()
        ->and(Settings::string('old:width'))->toBe('72')
        ->and(Settings::string('shop:days', 'none'))->toBe('none');
});
