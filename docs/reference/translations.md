---
description: Write, read, check and remove translated fields on an Eloquent model.
---

# Translations

## Write values

`setTranslation()` updates one attribute. `setTranslations()` merges fields into a
locale and keeps any values you omit. Both return the model.

```php
$post->setTranslation('en', 'title', 'Hello!')
    ->setTranslations('de', [
        'title' => 'Hallo!',
        'tags' => ['Startseite'],
    ])
    ->save();
```

You can read pending values immediately. Other instances see them after `save()`.
An explicit locale takes precedence over the model’s active locale.

## Read values

```php
$post->getTranslation('de', 'title');        // 'Hallo!'
$post->getTranslation('it', 'title');        // 'Hello!'
$post->getTranslation('it', 'title', false); // null
```

Pass `false` as the third argument to disable fallback.

```php
$post->getTranslations('de'); // ['title' => 'Hallo!', 'tags' => ['Startseite']]
$post->getTranslations();     // ['de' => [...]]
$post->localizations;         // Same map as getTranslations()
```

These maps include pending changes and exclude the base locale.
Use `getTranslation('en', 'title')` to read the base value with its Eloquent cast.

## Check availability

`hasLocale()` checks for a locale record or pending fields. The base locale is always available.
`hasTranslation()` checks one field without fallback. A `null` value counts as missing.

```php
$post->setTranslation('fr', 'title', 'Bonjour!');

$post->hasLocale('fr');              // true
$post->hasTranslation('fr', 'tags'); // false
```

## Remove values

```php
$post->removeTranslation('de', 'tags'); // One field
$post->forgetTranslations('fr');        // One locale
$post->forgetTranslations(['de', 'it']);
$post->forgetAllTranslations();
```

Removals take effect immediately and clear matching pending changes.
Removing the last field deletes the locale record. Base columns stay intact.

## Delete a model

`delete()` removes translations on permanent deletion. Models using `SoftDeletes`
keep translations until `forceDelete()`.

> [!WARNING]
> Bulk deletes such as `Post::where(...)->delete()` bypass model cleanup.
> Delete individual instances or clean up the related translations separately.
