---
description: Translate a post, switch languages and fall back to the original title.
---

# Usage

## Prepare the model

Add `Translatable` and list the attributes you want to translate. This example uses a
`posts` table with a `title` column and an optional JSON column named `tags`.

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Rat\Translatable\Concerns\Translatable;

class Post extends Model
{
    use Translatable;

    protected $fillable = ['title', 'tags'];
    protected $translatable = ['title', 'tags'];
    protected $casts = ['tags' => 'array'];
}
```

## Write translations

Assume `app.fallback_locale` is `en`. Pass a locale map for a text field or
set several fields for one language. Call `save()` to persist the changes.

```php
use App\Models\Post;

$post = new Post();
$post->title = ['en' => 'Hello!', 'de' => 'Hallo!'];

$post->setTranslations('fr', [
    'title' => 'Bonjour!',
    'tags' => ['accueil', 'actualités'],
])->save();
```

The English title stays in `posts.title`. German and French each get a translation record.

## Read a title

```php
app()->setLocale('de');

echo $post->title;           // Hallo!
echo $post->in('fr')->title; // Bonjour!
echo $post->in('it')->title; // Hello!
echo $post->title;           // Hallo!
```

`in()` returns a clone. A missing field falls back to the base language.
Use [`hasTranslation()`](/reference/translations#check-availability) to detect a missing value.

## List posts

```php
$posts = Post::orderByLocale('de', 'title')->paginate(20);

foreach ($posts as $post) {
    echo $post->in('de')->title;
}
```

The scope sets the sort order. Choose the display language separately.
See [Query Scopes](/reference/queries) for filtering and [Eager Loading](/reference/loading) for collections.
