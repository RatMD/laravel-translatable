---
description: Install Laravel Translatable and prepare the shared translations table.
---

# Getting Started

Laravel Translatable adds language support to Eloquent models. Keep the original text
in your model’s columns. One shared `translations` table stores all additional locales.

```php
$post->in('en')->title; // Hello!
$post->in('de')->title; // Hallo!
```

## Requirements

- PHP 8.2 or later
- Laravel 11, 12 or 13
- MySQL 8.0+, MariaDB 10.6+, PostgreSQL 13.22+ or SQLite 3.35+ with JSON support

For [MongoDB](/guide/configuration#mongodb) (experimental), use MongoDB 7+ and
`mongodb/laravel-mongodb` 5.8.2 or later in the 5.x series.

## Installation

Install the package with Composer.

```sh
composer require rat.md/laravel-translatable
```

Publish the migration once per application and run it on the connection that stores your models.

```sh
php artisan vendor:publish --tag="laravel-translatable-migrations"
php artisan migrate
```

Laravel discovers the service provider automatically. Publishing the
[configuration](/guide/configuration) is optional.

> [!TIP]
> Already using 0.1.x? Keep your existing table and follow the [upgrade guide](/guide/upgrade).

Next, [translate your first model](/guide/usage).
