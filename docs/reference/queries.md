---
description: Match translated values, find untranslated posts and sort by locale with Eloquent.
---

# Query Scopes

Use attributes declared in `$translatable`. Keys must start with a letter or underscore
and contain only ASCII letters, digits and underscores. Encrypted fields are excluded.

## Match a value

`whereLocale()` compares the stored value in one language. Missing translations
do not match the fallback text.

```php
Post::whereLocale('de', 'title', 'Hallo!')->get();
Post::whereLocale('en', 'title', 'Hello!')->get(); // Base column
```

`whereAnyLocale()` includes the base language by default. Pass a list to limit the search.
An empty list matches nothing.

```php
Post::whereAnyLocale('title', 'Hallo!')->get();

Post::where('published', true)
    ->whereAnyLocale('title', 'Bonjour!', ['fr', 'fr-CA'])
    ->get();
```

## Check locale coverage

```php
Post::whereHasLocale('de')->get();
Post::whereMissingLocale('fr')->get();
Post::whereDoesntHaveLocale('fr')->get(); // Alias of whereMissingLocale()
```

These scopes check for an entire locale record. A post with only German tags
still matches `whereHasLocale('de')`. All models have the base locale.

## Sort by locale

`orderByLocale()` defaults to `ASC` and accepts `DESC`. Missing values use the base column.

```php
$posts = Post::whereMissingLocale('fr')
    ->orderByLocale('de', 'title', 'ASC')
    ->orderBy('id')
    ->paginate(20);
```

```php
foreach ($posts as $post) {
    echo $post->in('de')->title;
}
```

Sorting leaves the display locale unchanged. Include the primary key in custom selections
so [eager loading](/reference/loading) can match each translation to its model.

## MongoDB

The driver uses a `$lookup` aggregation before pagination. Keep both collections
in the same database. Use regular model queries for localized sorting.
Grouped and distinct queries bypass the localized sort pipeline.
