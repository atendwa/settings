---
title: Traps
summary: Looks safe and is not, or looks odd and is right.
kind: reference
needs: [reading]
---

## A change that is not committed yet

```codebook
show: src/Support/SettingRows.php#SettingRows.load
focus: transactionLevel
```

Inside a transaction, the cache is neither read nor filled. Otherwise another request could get a value that is rolled back a moment later. The cache is emptied
after the commit, and memory after a rollback too.

## A secret that cannot be read must be replaceable

The model does not use Laravel's `encrypted` cast. With that cast, saving compares the old value with the new one, so it has to decrypt the old one. After a
change of `APP_KEY` that throws, and nobody could enter the secret again.

```codebook
show: src/Models/Setting.php#Setting.put
```

## The table may belong to somebody else

Many applications have a table called `settings`. The migration goes on when the table has the columns of this package, which is how applications with a copy of
version 1 move over. With other columns it stops, and says how to choose another name.

## A list in the form

Filament's field for tags turns everything into text. So only a list of texts gets it. Numbers, or names with values, are edited as JSON.

```codebook
show: src/Filament/Support/SettingField.php#SettingField.isTags
```

> [!careful]
> Whoever can see the page can change every setting. The gate `manageSettings` decides, and without one only the local environment is let in.

```quiz
ask: Somebody changed a value with `DB::table('settings')->update()`, and the application still shows the old one. Why?
right: Only the model empties the cache
wrong: The setting is encrypted
wrong: The type of the setting is wrong
why: Such a query sends no model events. Call `Settings::flush()` after it, or wait until the cache runs out.
```
