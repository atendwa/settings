---
title: What it is
summary: A table of values that people change, and a careful way to read it.
kind: introduction
---

Some values belong in the hands of the people who use an application: when a job runs, what a receipt says. This package keeps them in a table, and gives
them back in the right type. For how to use it, read the README.

**The rule that must never break: reading a setting never stops the application.** No table, no database, an unreadable secret: the caller gets its default.
Writing is the other way round, and tells about every mistake.

| You want to change | Go to |
|---|---|
| What code can ask for | [Settings](src/Settings.php#Settings) |
| Where the values are read from, and the cache | [SettingRows](src/Support/SettingRows.php#SettingRows) |
| The types, and what fits them | [SettingType](src/Enums/SettingType.php#SettingType) |
| How a value is saved | [Setting](src/Models/Setting.php#Setting) |
| The page | [SettingsPage](src/Filament/Pages/SettingsPage.php#SettingsPage) and [SettingField](src/Filament/Support/SettingField.php#SettingField) |
| Where the page appears | [SettingsPlugin](src/SettingsPlugin.php#SettingsPlugin) |

## Words

The **type** and the **description** belong to the code, and follow it each time a setting is defined. The **value** belongs to the people, and the code never
overwrites it.

## Run it here

```bash
composer install
composer quality         # Pint, Rector, Sloppy, PHPStan and Pest
composer test:coverage   # needs pcov
```

The tests need no application: they bring their own panels. Filament is optional, and an arch test keeps it out of the core.

```list
of: packages
illuminate/support: Fixes which versions of Laravel work.
illuminate/console: The commands.
illuminate/database: The table and its model.
```

```list
of: commands
settings:show: The same list as the page, for a server without a panel.
settings:set: Changes one setting, with the same rules as the page.
```
