<?php

declare(strict_types=1);

use Atendwa\Settings\Enums\SettingType;
use Atendwa\Settings\Facades\Settings;

it('shows the settings of a group without secrets', function (): void {
    Settings::define('mail:password', 'open-sesame', encrypted: true);
    Settings::define('mail:enabled', true);
    Settings::define('mail:from');
    Settings::define('shop:name', 'Canteen');

    pending('settings:show', ['group' => 'mail'])
        ->expectsTable(['Key', 'Type', 'Value'], [
            ['mail:enabled', 'boolean', 'On'],
            ['mail:from', 'string', 'Not set'],
            ['mail:password', 'string', 'Hidden'],
        ])
        ->assertSuccessful();
});

it('says so when there is nothing to show', function (): void {
    pending('settings:show')->expectsOutputToContain('There are no settings here.')->assertSuccessful();
});

it('changes a setting', function (mixed $old, string $typed, mixed $new): void {
    Settings::define('shop:value', $old);

    pending('settings:set', ['key' => 'shop:value', 'value' => $typed])->expectsOutputToContain('Changed')->assertSuccessful();

    expect(setting('shop:value'))->toBe($new);
})->with([[true, 'no', false], [1, '5', 5], [['a'], '["b"]', ['b']], ['a', 'b', 'b']]);

it('asks for a secret, so that it is not in the history of the shell', function (): void {
    Settings::define('mail:password', 'old', encrypted: true);

    pending('settings:set', ['key' => 'mail:password'])->expectsQuestion('Value', 'new')->assertSuccessful();

    expect(setting('mail:password'))->toBe('new');
});

it('refuses a wrong value or key', function (): void {
    Settings::define('shop:open', '08:00', SettingType::Time);

    pending('settings:set', ['key' => 'shop:open', 'value' => 'early'])->assertFailed();
    pending('settings:set', ['key' => 'shop:nmae', 'value' => 'a'])->expectsOutputToContain('There is no setting [shop:nmae].')->assertFailed();

    expect(setting('shop:open'))->toBe('08:00');
});
