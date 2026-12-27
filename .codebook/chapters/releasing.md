---
title: Releasing
summary: How a change reaches the applications that use it.
kind: reference
---

1. A branch from `develop`, and a pull request to it. CI runs the tests with a coverage minimum of 95 %, the checks of `composer quality`, and PHP
   Insights with a minimum of 90.
2. Write what changed under `Unreleased` in `CHANGELOG.md`. A changed table, key format or type is a **major** change: the values of people are at stake.
3. When it is time to release, rename `Unreleased` to `[2.1.0] - 2027-01-31`, with the right version and date, and merge `develop` into `main`.
   `.github/workflows/release.yml` then makes the tag `v2.1.0` and a release with that section as its text. Packagist takes the version from the tag.

Merging without a new version in the changelog releases nothing. Nothing but `develop` goes into `main`.

The tests run on Laravel 13 with PHP 8.4, and on Laravel 12 with PHP 8.3. Pest 5 does not install next to Laravel 12, so `tests.yml` takes Pest 4 there.

`.gitattributes` leaves out tests, tools and this book. A new file at the top must be added there, or it ends up in every `vendor` folder.

## Where to continue

- Settings for each team or user are not here. That needs another key and another cache, not a flag.
- All settings are read together. With thousands of them, read by group.
