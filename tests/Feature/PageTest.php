<?php

declare(strict_types=1);

use Atendwa\Settings\Enums\SettingType;
use Atendwa\Settings\Facades\Settings;
use Atendwa\Settings\Filament\Pages\SettingsPage;
use Atendwa\Settings\Models\Setting;
use Atendwa\Settings\Tests\Fixtures\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Livewire\livewire;

beforeEach(function (): void {
    Gate::define('manageSettings', fn (): bool => true);
    actingAs(User::query()->create(['name' => 'Ann']));
});

/**
 * @return Testable<Component>
 */
function change(Setting $setting, mixed $value): Testable
{
    return livewire(SettingsPage::class)->callAction(TestAction::make('change')->table($setting), ['value' => $value]);
}

it('is closed until the application opens it', function (): void {
    get('/admin/settings')->assertOk();

    Gate::define('manageSettings', fn (User $user): bool => $user->name === 'Ben');
    get('/admin/settings')->assertForbidden();
});

it('shows what people need, and no secrets', function (): void {
    Settings::define('mail:password', 'open-sesame', encrypted: true);
    Settings::define('shop:opening_time', '08:00', SettingType::Time, 'When the till opens');
    Settings::define('shop:name', '<script>alert(1)</script>');

    get('/admin/settings')
        ->assertSeeText(['Mail', 'Password', 'Hidden', 'Opening time', '08:00', 'When the till opens', '<script>alert(1)</script>'])
        ->assertDontSee('<script>alert(1)</script>', escape: false)
        ->assertDontSee('open-sesame');
});

it('changes a setting of each type', function (SettingType $type, mixed $old, mixed $typed, mixed $new): void {
    $setting = Settings::define('shop:value', $old, $type);

    change($setting, $typed)->assertHasNoFormErrors()->assertNotified('Saved');

    expect(setting('shop:value'))->toBe($new);
})->with([
    [SettingType::String, 'a', 'b', 'b'],
    [SettingType::String, 'a', null, null],
    [SettingType::Text, 'a', "b\nc", "b\nc"],
    [SettingType::Integer, 1, '5', 5],
    [SettingType::Decimal, 1.5, '2.25', 2.25],
    [SettingType::Boolean, true, false, false],
    [SettingType::Array, ['a'], ['a', 'b'], ['a', 'b']],
    [SettingType::Array, ['a' => 1], '{"a": {"b": 2}}', ['a' => ['b' => 2]]],
    [SettingType::Date, '2026-12-27', '2027-01-31', '2027-01-31'],
    [SettingType::Time, '08:00', '17:30', '17:30'],
    [SettingType::Color, '#ff0000', '#00ff00', '#00ff00'],
]);

it('fills the form with the value of now, except for a secret', function (SettingType $type, mixed $value, mixed $state, bool $encrypted): void {
    $setting = Settings::define('shop:value', $value, $type, encrypted: $encrypted);

    livewire(SettingsPage::class)
        ->mountAction(TestAction::make('change')->table($setting))
        ->assertSchemaStateSet(['value' => $state]);
})->with([
    [SettingType::Time, '17:30', '17:30', false],
    [SettingType::Array, [1, 2], "[\n    1,\n    2\n]", false],
    [SettingType::String, 'open-sesame', null, true],
]);

it('refuses a wrong value', function (SettingType $type, mixed $old, mixed $typed): void {
    $setting = Settings::define('shop:value', $old, $type);

    change($setting, $typed)->assertHasFormErrors(['value']);

    expect(setting('shop:value'))->toBe($old);
})->with([
    [SettingType::Integer, 1, '1.5'],
    [SettingType::Color, '#ff0000', 'red'],
    [SettingType::Array, ['a' => 1], '{"a":'],
    [SettingType::Array, ['a' => 1], '5'],
    [SettingType::String, 'a', str_repeat('a', 256)],
]);

it('keeps a secret when nothing is typed, and replaces it otherwise', function (): void {
    $setting = Settings::define('mail:password', 'old', encrypted: true);

    change($setting, null)->assertHasNoFormErrors()->assertNotNotified('Saved');
    expect(setting('mail:password'))->toBe('old');

    change($setting, 'new')->assertNotified('Saved');
    expect(setting('mail:password'))->toBe('new');
});

it('does not save for someone who lost access while the page was open', function (): void {
    $setting = Settings::define('shop:name', 'Canteen');
    $page = livewire(SettingsPage::class);
    Gate::define('manageSettings', fn (): bool => false);

    $page->assertActionHidden(TestAction::make('change')->table($setting));
});
