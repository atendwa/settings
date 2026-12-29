# atendwa/settings

[![PHP](https://img.shields.io/packagist/dependency-v/atendwa/settings/php?label=php&color=777BB4)](https://packagist.org/packages/atendwa/settings)
[![Laravel](https://img.shields.io/packagist/dependency-v/atendwa/settings/illuminate%2Fsupport?label=laravel&color=FF2D20)](https://packagist.org/packages/atendwa/settings)
[![Filament](https://img.shields.io/badge/filament-%5E5%20(optional)-FDAE4B)](https://filamentphp.com)
[![Release](https://img.shields.io/packagist/v/atendwa/settings?label=release&color=007EC6)](https://packagist.org/packages/atendwa/settings)
[![License](https://img.shields.io/packagist/l/atendwa/settings?label=license&color=97CA00)](https://github.com/atendwa/settings/blob/develop/LICENSE.md)
[![Tests](https://github.com/atendwa/settings/actions/workflows/tests.yml/badge.svg?branch=develop)](https://github.com/atendwa/settings/actions/workflows/tests.yml)
[![Quality](https://github.com/atendwa/settings/actions/workflows/quality.yml/badge.svg?branch=develop)](https://github.com/atendwa/settings/actions/workflows/quality.yml)

Settings that people change while your Laravel application runs: typed, cached, encrypted where needed, and safe to read before the table exists.
With a page for Filament.

```php
setting('sync:time', '22:00');
```

<img class="filament-hidden" src="https://raw.githubusercontent.com/atendwa/settings/develop/art/cover.jpg" alt="Settings for Laravel and Filament">

![The settings by group](https://raw.githubusercontent.com/atendwa/settings/develop/art/settings.jpg)

![Changing a colour](https://raw.githubusercontent.com/atendwa/settings/develop/art/change.jpg)

## Requirements

- PHP 8.3 or newer
- Laravel 12.20 or newer, or 13
- Optional: Filament 5 for a page to change the settings

## Installation

```bash
composer require atendwa/settings
php artisan migrate
```

## Usage

### Define

A setting has a key made of a group and a name. Define your settings in a migration or a seeder:

```php
use Atendwa\Settings\Enums\SettingType;
use Atendwa\Settings\Facades\Settings;

Settings::define('sync:enabled', true, description: 'Update the staff list every night');
Settings::define('sync:time', '22:00', SettingType::Time);
Settings::define('mail:password', encrypted: true);

Settings::defineGroup('recipes', ['overhead_percentage' => 40, 'profit_percentage' => 25]);
```

You can run this again at any time. A setting that exists keeps its value, and takes the type and description you give here. When the value does not fit
a new type, you get a `ValidationException`.

The type comes from the value, unless you name one: `String`, `Text`, `Integer`, `Decimal`, `Boolean`, `Array`, `Date` (`2027-01-31`), `Time` (`22:00`) or
`Color` (`#02338d`).

### Read

```php
setting('sync:enabled');                  // true
setting('sync:missing', 'default');       // 'default'
Settings::integer('recipes:overhead_percentage', 40);
Settings::group('sync');                  // ['enabled' => true, 'time' => '22:00']
```

`Settings::string()`, `integer()`, `float()` and `boolean()` always return that type. In a constructor or a method that Laravel calls:

```php
use Atendwa\Settings\Attributes\Setting;

public function handle(#[Setting('sync:enabled', false)] bool $enabled): int
```

### In service providers and schedules

You can read settings in service providers, routes and `routes/console.php`. When the table does not exist yet, you get your default, so `php artisan migrate`
works on an empty database. When the database cannot be reached, you get your default too, and the reason is reported.

Two things to know:

- Before `boot()`, a setting is read from the database each time, because Laravel's cache is not ready yet. Prefer `boot()` to `register()`.
- `php artisan config:cache` writes everything in the config to a file, also what a service provider put there. Do not put a secret from a setting in the config.

### Change

```php
Settings::set('sync:time', '23:30');
Settings::delete('sync:time');
```

```bash
php artisan settings:show sync
php artisan settings:set sync:time 23:30
```

`set()` throws a `SettingNotFound` for a key that is not defined, and a `ValidationException` for a value of the wrong type. Leave the value out of
`settings:set` to be asked for it, so that a secret does not stay in the history of your shell.

After a change made without the package, such as `DB::table('settings')->update()`, call `Settings::flush()`. Migrations do that by themselves.

### Filament

```php
use Atendwa\Settings\SettingsPlugin;

$panel->plugin(SettingsPlugin::make());
```

The page lists the settings by group, each with a form that fits its type. An encrypted value is never shown; you can only replace it. Outside `local`, say
who may use the page:

```php
Gate::define('manageSettings', fn (User $user): bool => $user->is_admin);
```

#### Where the page goes

```php
SettingsPlugin::make()
    ->navigationGroup('System')
    ->navigationSort(20);
```

| Method | Key in `page` |
|---|---|
| `cluster()` | `cluster` |
| `navigationGroup()` | `group` |
| `navigationParentItem()` | `parent_item`; the item must exist in the same group |
| `navigationSort()` | `sort` |
| `registerNavigation()` | `navigation`; `false` hides it from the menu |
| `navigationLabel()` | `label` |
| `navigationIcon()`, `activeNavigationIcon()` | `icon`, `active_icon` |
| `slug()` | `slug` |

The plugin's settings hold for its own panel and win over the config.

### Events

`SettingCreated` and `SettingUpdated` carry the setting:

```php
use Atendwa\Settings\Events\SettingUpdated;

Event::listen(fn (SettingUpdated $event) => Log::info("{$event->setting->key} was changed", ['by' => auth()->id()]));
```

## Configuration

| Environment | Default | Meaning |
|---|---|---|
| `SETTINGS_TABLE` | `settings` | the table |
| `SETTINGS_CACHE_STORE` | your default store | where the settings are cached |
| `SETTINGS_CACHE_SECONDS` | `3600` | how long; `0` reads the database in each request |

`php artisan vendor:publish --tag=settings-config` publishes the other settings:

| Key | Meaning |
|---|---|
| `model` | your own model, which extends `Atendwa\Settings\Models\Setting`, for example with an audit trail or soft deletes |
| `page.*` | [where the page goes](#where-the-page-goes) in Filament |

## Limits

- Settings belong to the whole application, not to a user or a team.
- A string holds 255 characters, a text 8000.
- Encryption uses your `APP_KEY`. Without the old key in `APP_PREVIOUS_KEYS`, a new `APP_KEY` makes encrypted settings unreadable: you get the default until
  you enter them again.

## Upgrading from 1.x

`php artisan migrate` keeps your settings and brings their types up to date. In your code:

| 1.x | 2 |
|---|---|
| `Settings::create([...])`, `createSetting([...])` | `Settings::define('group:name', $value)` |
| `Settings::update($key, $value)`, `updateSetting($key, $value)` | `Settings::set($key, $value)` |
| `Settings::show($key)` | `Settings::get($key)` |
| `Settings::get($key)`, `getSetting($key)` | `Settings::query()->firstWhere('key', $key)` |
| `settingGroup($group)` | `Settings::group($group)`, an array by name |
| `Settings::fromKeys($keys)`, `settings($keys)` | `setting()` for each key |
| trait `SeedsSettings` | `Settings::defineGroup()` |
| `setting:show`, `setting:group`, `setting:create`, `setting:update`, `SETTINGS_BLOCK` | `settings:show`, `settings:set`; the others are gone |

`setting()` no longer throws for a key that does not exist: it gives your default. Publish the config again, and define the gate `manageSettings`.

## Testing

```bash
composer install
composer quality
```

How it works inside is in the [Codebook](https://github.com/atendwa/settings/tree/develop/.codebook/chapters).

## Changelog

See [CHANGELOG.md](https://github.com/atendwa/settings/blob/develop/CHANGELOG.md).

## License

MIT. See [LICENSE.md](https://github.com/atendwa/settings/blob/develop/LICENSE.md).
