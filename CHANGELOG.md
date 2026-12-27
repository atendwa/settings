# Changelog

All notable changes to `atendwa/settings` are documented here, in the form of [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [2.0.0] - 2026-12-27

A new design. [How to upgrade](https://github.com/atendwa/settings/blob/develop/README.md#upgrading-from-1x).

### Added

- `Settings::define()` and `defineGroup()`, which you can run again without losing what people changed.
- `Settings::string()`, `integer()`, `float()` and `boolean()`, which always return that type.
- Types for text, whole numbers and decimals, and a description for each setting.
- A cache. Encrypted values stay encrypted in it.
- Your own model, set in the config.
- The plugin and the config choose the page's cluster, group, parent item, sort, label, icons and address, for each panel.

### Changed

- `setting()` gives your default when the key, the table or the database is missing. It threw an exception.
- `Settings::set()` replaces `update()`, and `settings:show` and `settings:set` replace the old commands.
- The Filament page is optional, and closed outside `local` until you define the gate `manageSettings`.
- Needs PHP 8.3 and Laravel 12.20 or 13, and nothing that is missing from Packagist.

### Removed

- `SETTINGS_BLOCK`, the trait `SeedsSettings`, and all helpers except `setting()`.

### Fixed

- Reading a setting in a service provider made `php artisan migrate` fail on an empty database.
- Whole numbers came back as text, and text that is no number as 0.
- The Filament page showed encrypted values.
- Encrypted settings made by a seeder came back in the wrong form.

## [1.0.4] - 2025-09-18

- Last version of the first design.
