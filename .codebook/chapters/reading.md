---
title: From key to value
summary: What happens when code asks for a setting, early or late.
kind: concept
needs: [what-it-is]
---

The first question in a request reads all settings at once. They stay in memory until the request or job ends.

```codebook
show: src/Support/SettingRows.php#SettingRows.all
```

`rescue` reports a failure and goes on without settings, so everything gets its default. It is remembered as well, so a database that is down is reported once
and not for each setting.

## Is there a table?

```codebook
show: src/Support/SettingRows.php#SettingRows.fetch
focus: hasTable
```

It asks first, and does not wait for the query to fail. On PostgreSQL, a failed query inside a transaction spoils the whole transaction, and migrations run in
one. Version 1 failed there.

## Before Laravel is ready

Service providers may read settings in `register()`. At that moment the cache does not exist, and models have no database.

```codebook
show: src/Support/SettingRows.php#SettingRows.canUseModels
```

Until then, the rows come straight from the table and are not remembered. Once the models work, the application's own model reads them, with its scopes, such as
soft deletes.

```quiz
ask: The database is down, and a page asks for ten settings. What happens?
right: Ten defaults, and one report
wrong: Ten defaults, and ten reports
wrong: The page fails with the first setting
why: The empty answer is remembered for the request, like a good one.
```
