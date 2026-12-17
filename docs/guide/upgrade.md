---
description: Upgrade from 0.1.x and check configuration, encrypted translations and API responses.
---

# Upgrade to 0.2.0

Keep the existing translations table or collection and its unique index.

## Before updating

Check for translated fields that use Laravel’s built-in `encrypted` casts.
Earlier versions stored their translated values as plaintext. Back up these values
and plan to rewrite them before enabling reads in 0.2.0.

```sh
composer require "rat.md/laravel-translatable:^0.2.0"
```

## Check configuration

If you published `config/translatable.php`, set `translatable_model` to `null`
for automatic driver selection. Keep intentional overrides.
For MongoDB, see the [driver requirements](/guide/configuration#mongodb).

## Rewrite encrypted fields

Pass the original, decoded value to the setter for each affected locale and field.
Read it from your backup, as the new getter expects ciphertext.

```php
$post->setTranslation('de', 'private_notes', $originalValue)->save();
```

## Review application code

- Use declared attribute names for [query scopes](/reference/queries). Encrypted fields cannot be filtered or sorted.
- Check API responses. The raw `translations` relation is now hidden by default.
- Remove redundant lookups after `orderByLocale()`. It loads translations automatically for additional locales.
- Review deletion workflows. Permanent model deletes now remove associated translations.

See the [changelog](/changelog/overview) for all changes.
