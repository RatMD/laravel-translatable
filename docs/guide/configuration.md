---
description: Configure the base locale, array casts, translation model and MongoDB connection.
---

# Configuration

Publish `config/translatable.php` to override the defaults.

```sh
php artisan vendor:publish --tag="laravel-translatable-config"
```

## Package options

These are all three settings in `config/translatable.php` and their defaults.

```php
return [
    'array_like_casts' => [
        'array',
        'json',
        'object',
        'collection',
        'encrypted:array',
        'encrypted:object',
        \Illuminate\Database\Eloquent\Casts\AsArrayObject::class,
        \Illuminate\Database\Eloquent\Casts\AsCollection::class,
    ],
    'array_like_attributes' => [],
    'translatable_model' => null,
];
```

| Option | Type | Purpose |
| --- | --- | --- |
| `array_like_casts` | `array` | Treat these casts as array values instead of locale maps. |
| `array_like_attributes` | `array` | Treat these field names as array values on every model. |
| `translatable_model` | `class-string` or `null` | Use a custom translation model or select one by database driver. |

Publishing a shorter cast list replaces the defaults. Keep the entries you still use.

## Base locale

`config('app.fallback_locale')` identifies the language stored on the model.
`app()->getLocale()` selects the language for reads and writes unless you
[choose one on the model](/reference/locales).

> [!WARNING]
> Changing the base locale changes how existing columns are interpreted.
> Move the stored values first if you need to change languages.

## Array values

Declare translatable fields in `$translatable`. The trait treats arrays on text fields
as locale maps. Use an Eloquent cast for JSON data.

```php
protected $translatable = ['title', 'tags'];
protected $casts = ['tags' => 'array'];
```

```php
$post->setTranslation('de', 'tags', ['Reisen', 'Tipps'])->save();
$post->isArrayLikeField('tags'); // true
```

## Model overrides

Extend the global lists on a single model. For example, add a custom cast for
`tags` and treat `metadata` as an array when a mutator handles storage.

```php
protected $translatable = ['title', 'tags', 'metadata'];
protected $casts = ['tags' => TagList::class];

protected $translatableArrayCastTypes = [TagList::class];
protected $translatableArrayAttributes = ['metadata'];
```

`$translatableArrayCastTypes` extends `array_like_casts`.
`$translatableArrayAttributes` extends `array_like_attributes`.
These lists control how the trait interprets assignments. Eloquent still needs
a cast or mutator to store arrays in a SQL column.

## Translation model

Leave `translatable_model` at `null` for automatic selection. A translation model
inherits its parent’s connection unless it declares its own.

For a custom SQL model, extend `Rat\Translatable\Models\Translation`.
Set `$translationModel` on a parent model to override `translatable_model` for that model.

```php
protected $translationModel = \App\Models\PostTranslation::class;
```

Use the same database for both models when filtering or sorting across them.

## MongoDB

```sh
composer require "mongodb/laravel-mongodb:^5.8.2"
```

Use `MongoDB\Laravel\Eloquent\Model` as your base model and set its connection
to `mongodb`. Run the package migration with MongoDB as the default connection
to create the collection and its unique index.

The trait selects `Rat\Translatable\Collections\Translation` automatically.
Extend this class for a custom MongoDB translation model. Locale sorting uses
`$lookup` within the same database.
