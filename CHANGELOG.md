rat.md/laravel-translatable / Changelog
=======================================

## Version 0.1.4 (Beta)
- Fix: Reuse eager-loaded translations, including missing locales, to avoid N+1 queries.
- Fix: Invalidate translation caches and loaded relations after writes or removals.

## Version 0.1.3 (Beta)
- Add: Support for Laravel 13.
- Add: PHPDoc Typings.
- Fix: Used wrong primary key name on `scopeOrderByLocale()`.

## Version 0.1.2 (Beta)
- Update: Don't force id as primary key identifier.
- Fix: Throw on `scopeOrderByLocale` for MongoDB driver before executing any code.
- Fix: Wrong config naming on merge.
- Fix: Database migration hasn't been published.

## Version 0.1.1 (Beta)
- Update: Change Composer namespace.
- Fix: Wrong asset naming.

## Version 0.1.0 (Beta)
- Initial Release.
