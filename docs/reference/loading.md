---
description: Avoid N+1 queries, inspect stored translation records and clear cached values.
---

# Eager Loading & Cache

## Load a collection

Fetch translations alongside your models to avoid one lookup per post.

```php
$posts = Post::with('translations')->get();

foreach ($posts as $post) {
    echo $post->in('de')->title;
}
```

For a non-empty SQL result, this takes two queries. The first loads posts and the
second loads their translations, including other available languages.

## Sort a collection

`orderByLocale()` adds eager loading for non-base languages. When you need
only the sort order, opt out after applying the scope.

```php
$posts = Post::orderByLocale('de', 'title')
    ->without('translations')
    ->get();
```

## Limit the languages

```php
$posts = Post::with([
    'translations' => fn ($query) => $query->whereIn('locale', ['de', 'fr']),
])->orderByLocale('de', 'title')->get();
```

> [!IMPORTANT]
> A loaded relation is authoritative. Reading Italian in this example returns
> the base value even if an Italian translation exists in the database.

## Access stored records

```php
$rows = $post->translations()->get();
$row = $post->getTranslationModel('de'); // Translation model or null
```

Use [`getTranslations()`](/reference/translations#read-values) for a map that includes
pending changes. The raw `translations` relation is hidden from serialized models
by default. Use an API resource to expose selected translations.

## Clear the cache

Saving or removing translations invalidates the affected cache entries.
After an external update, clear the instance cache or reload the relation.

```php
$post->flushTranslationCache('de'); // One locale
$post->flushTranslationCache();     // All locales
$post->load('translations');        // Reload now
```

Both flush calls also unset the loaded relation.
