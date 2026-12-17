<p align="center">
    <a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a>
</p>

<p align="center">
    <a href="https://laravel.com" target="_blank">Laravel</a> is an accessible and powerful <a href="http://php.net" target="_blank">PHP</a> web application framework with an expressive and elegant syntax.
</p>

---

A RAT solution for translatable Eloquent models
===============================================

Most Laravel translatable packages force you to either convert your translatable attributes into a 
JSON column on the same table (for storing all strings on one place), or requires you to create and 
maintain a dedicated `{model}_translations` table for each model.

Both approaches work, but they either bloat your base table with JSON logic or force you to manage a 
growing number of nearly identical tables.

`rat.md/laravel-translatable` takes a different path — inspired by OctoberCMS — by using a 
**single, shared translations table** for all your models.

- [Documentation Page](https://docs.rat.md/laravel-translatable)
- [GitHub Pages mirror](https://ratmd.github.io/laravel-translatable)

## Features

- **Support for** MySQL, MariaDB, PostgreSQL, SQlite and MongoDB (Driver-aware querying and sorting).
- **One polymorphic translations table** for everything — no extra migrations per model.  
- **Keep your default language clean** in the model’s own columns, exactly where it belongs.  
- **Transparent reads and writes** through the model’s attributes, with automatic fallback.  

## Requirements

- PHP ≥ 8.2
- Laravel ≥ 11 | ≥ 12 | ≥ 13
- SQLite ≥ 3.35 | MySQL ≥ 8.0 | MariaDB ≥ 10.6 | PostgreSQL ≥ 13.22
- Only required for MongoDB driver (experimental):
    - MongoDB ≥ v7.0 (may work with ≥ v5.0 too)
    - [mongodb/laravel-mongodb ≥ 5.8.2](https://github.com/mongodb/laravel-mongodb)


## Installation

Install the package via composer:

```bash
composer require rat.md/laravel-translatable
```

Publish and run the migrations using:

```bash
php artisan vendor:publish --tag="laravel-translatable-migrations"
php artisan migrate
```

Publish the configuration file with:

```bash
php artisan vendor:publish --tag="laravel-translatable-config"
```

## Usage

### Upgrading from 0.1.x

Set `translatable_model` to `null` in previously published configurations to enable automatic SQL 
and MongoDB detection. A custom model can still override the connection. The existing table and 
unique index are sufficient.

Translations for Laravel's built-in encrypted casts are now encrypted. If you previously stored 
plaintext translations for such fields, back them up and rewrite the affected values with 
`setTranslation()` before reading them through 0.2.0. Encrypted fields cannot be filtered or sorted 
by the locale scopes.

### Preparing your models

Simply add the `Translatable` trait to your Eloquent models and declare which attributes should 
support translations. Array-Like attributes must be declared either in your `$casts` or in the 
package-native `$translatableArrayAttributes` model property.

```php
use Rat\Translatable\Concerns\Translatable;

class Post extends Model
{
    use Translatable;

    protected $fillable = ['title', 'content', 'tags'];
    protected $translatable = ['title', 'content', 'tags'];
    protected $casts = [
        'tags' => 'array'
    ];
}
```

### Setting translations

Set translations in known / familiar ways.

```php
// Mass assignment
Post::create([
    'title' => [
        'en' => 'Hello World',
        'de' => 'Hallo Welt',
    ]
]);

// Manual assignment
$post = new Post;
$post->title = 'Hello World';
$post->setTranslation('de', 'title', 'Hallo Welt');
$post->save();

// Manual assignment using withLocale()
$post = new Post;
$post->title = 'Hello World';
$post->withLocale('de', function ($model) {
    $model->title = 'Hallo Welt';
});
```

### Retrieving translations

Access translations directly, use helpers, or switch the application/model locale.

```php
$post = Post::first();

// Direct access based on app()->getLocale()
echo $post->title;
app()->setLocale('de');
echo $post->title;

// Manual access
echo $post->getTranslation('de', 'title');
echo $post->getTranslations('de')['title'];

// Access by mutating model locale
$post->locale('de');
echo $post->title;

// Access by cloning model with desired locale
echo $post->in('de')->title;

// Access by using withLocale()
$post->withLocale('de', function ($model) {
    echo $model->title;
});
```

### Managing translations

```php
$post->setTranslations('de', ['title' => 'Hallo', 'tags' => ['eins', 'zwei']]);
$post->hasLocale('de');                // true, even before save()
$post->hasTranslation('de', 'title');  // true, without fallback
$post->save();

$post->getTranslations('de');         // All German values
$post->getTranslations();             // Additional locales only
$post->removeTranslation('de', 'title');
$post->forgetTranslations('de');       // Also accepts ['de', 'fr']
$post->forgetAllTranslations();
```

Setters merge values and defer storage until save. Removals apply immediately and clear pending
changes. The base locale is always available and protected from removal. Locale maps accept
tags such as `de_DE`, `zh-Hant` and `fil`. Use the same spelling when reading and writing.

Hard deletes on model instances remove translations. Soft deletes preserve them.
Bulk query deletes bypass the model and require separate cleanup. SQL saves with pending
translations use a transaction on the parent connection. MongoDB updates individual fields
atomically within each translation document. For cross-document atomicity use an explicit
transaction on a transaction-capable MongoDB deployment.

### Eager loading translations

Load translations together with model collections to avoid one additional query per model:

```php
$posts = Post::with('translations')->get();

foreach ($posts as $post) {
    echo $post->in('de')->title;
}
```

A loaded relation is authoritative: a missing locale falls back to the model's base value
without another query. When constraining the relation to specific locales, include every locale
you intend to read. Saving or removing translations invalidates the loaded relation.

The raw `translations` relation is excluded from serialization by default. To expose all
translations deliberately, add it to the model's visible allowlist or use an API resource.

### Querying by locale

Query, filter, and sort your models by translated values across different locales.

Use declared translatable column names with letters, digits and underscores. `whereLocale()` 
compares an exact locale without fallback. `whereAnyLocale()` includes the base locale unless a 
locale list restricts the search. An empty list matches nothing. Sorting falls back to the base 
column. For a non-base locale, `orderByLocale()` eager loads translations in one additional query to 
avoid per-model reads. Existing eager load constraints are preserved. Include the model key in 
custom selections. Use `->without('translations')` after sorting to opt out when only the ordering 
is needed.

MongoDB uses a lookup in the same database before pagination. Use normal document queries for 
localized sorting, as grouped and distinct queries do not return full model documents.

```php
Post::whereLocale('de', 'title', 'Hallo Welt')->get();
Post::query()->whereLocale('de', 'title', 'Hallo Welt')->get();

Post::whereAnyLocale('title', 'Hallo Welt')->get();
Post::whereAnyLocale('title', 'Hallo Welt', ['de', 'fr'])->get();
Post::whereHasLocale('de')->get();
Post::whereMissingLocale('de')->get(); // or "whereDoesntHaveLocale"

Post::orderByLocale('de', 'title', 'ASC')->get();
```

## Documentation

Read the [Getting Started guide](docs/guide/start.md) or browse the [method reference](docs/reference/overview.md).
Run the VitePress site locally from the package root.

```sh
npm ci
npm run dev
```

Use `npm run build` to generate the static site in `.vitepress/dist` and `npm run preview`
to check it under `/laravel-translatable/`. Or simple visit

- the [Documentation Page](https://docs.rat.md/laravel-translatable) or
- the [GitHub Pages](https://ratmd.github.io/laravel-translatable) mirror.

## Testing

The default suite uses SQLite in memory. Use disposable databases for integration tests.
MongoDB tests require a database named `translatable_test_*` and clear both test collections.

```bash
./vendor/bin/pest
```

## Changelog

For changes specific to this Laravel package, please refer to the [CHANGELOG](CHANGELOG.md).

## Copyright & License

Published under the [MIT License](LICENSE.md). \
Copyright © 2024 - 2026 Sam <sam@rat.md> (https://rat.md)

rat.md is an open-source initiative by pytesNET.
