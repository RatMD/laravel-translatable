---
description: Choose a locale on a model, on a clone or for one callback.
---

# Locales

## getBaseLocale()

Returns the language of the model’s own columns. The examples use English.

```php
$post->getBaseLocale(); // 'en'
```

## locale()

Changes the current instance. Subsequent attribute reads and writes use this locale.

```php
$post->locale('de');
$post->title = 'Hallo!';
$post->save();

$post->locale(); // Select the current application locale
```

## in()

Returns a clone. Use this to display two languages side by side.

```php
$post->locale('de');

echo $post->in('fr')->title; // Bonjour!
echo $post->title;           // Hallo!
```

## withLocale()

Runs a callback on the same instance and returns its result.
The previous locale is restored even if the callback throws.

```php
$title = $post->withLocale('fr', fn ($model) => $model->title);
```

> [!TIP]
> Use the same locale tag throughout your application. `de_DE` and `de-DE` are separate keys.
