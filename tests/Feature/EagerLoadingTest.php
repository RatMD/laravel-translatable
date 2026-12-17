<?php declare(strict_types=1);

use Illuminate\Support\Facades\DB;

it('reads and serializes eager-loaded collections without per-model translation queries', function (): void {
    $class = get_post_class();
    for ($index = 0; $index < 5; $index++) {
        $class::create(['title' => ['en' => 'Base '.$index, 'de' => 'Deutsch '.$index]]);
    }
    $class::create(['title' => 'Base only']);

    $connection = DB::connection();
    $connection->enableQueryLog();
    $connection->flushQueryLog();
    try {
        $posts = $class::with('translations')->get();
        expect($connection->getQueryLog())->toHaveCount(2);
        $connection->flushQueryLog();
        foreach ($posts as $post) {
            $expected = $post->getRawOriginal('title') === 'Base only'
                ? 'Base only'
                : str_replace('Base ', 'Deutsch ', $post->getRawOriginal('title'));
            expect($post->in('de')->title)->toBe($expected)
                ->and($post->in('de')->toArray()['title'])->toBe($expected)
                ->and($post->getTranslation('de', 'title'))->toBe($expected)
                ->and($post->in('fr')->title)->toBe($post->getRawOriginal('title'));
        }
        expect($connection->getQueryLog())->toBeEmpty();
    } finally {
        $connection->disableQueryLog();
    }
});

it('prefers reloaded relations over an earlier lazy translation cache', function (): void {
    $post = get_post_class()::create(['title' => ['en' => 'Base', 'de' => 'Before']]);
    expect($post->in('de')->title)->toBe('Before');
    // Populate the original instance's cache as well as the clone's cache.
    expect($post->getTranslation('de', 'title'))->toBe('Before');
    $translation = $post->translations()->where('locale', 'de')->firstOrFail();
    $translation->strings = ['title' => 'After'];
    $translation->save();
    $post->load('translations');

    expect($post->in('de')->title)->toBe('After')
        ->and($post->getTranslation('de', 'title'))->toBe('After');
});

it('invalidates eager-loaded translations after saving a changed value', function (): void {
    $post = get_post_class()::create(['title' => ['en' => 'Base', 'de' => 'Before']]);
    $post->load('translations');
    $post->setTranslation('de', 'title', 'After')->save();

    expect($post->relationLoaded('translations'))->toBeFalse()
        ->and($post->in('de')->title)->toBe('After')
        ->and($post->getTranslations('de')['title'])->toBe('After');
});

it('invalidates eager-loaded missing locales after adding a translation', function (): void {
    $post = get_post_class()::create(['title' => 'Base']);
    $post->load('translations');
    expect($post->getTranslation('de', 'title', false))->toBeNull();
    $post->setTranslation('de', 'title', 'New')->save();

    expect($post->in('de')->title)->toBe('New');
});

it('invalidates lazy and eager caches after removing a field or its last translation', function (bool $eager): void {
    $post = get_post_class()::create(['title' => ['en' => 'Base', 'de' => 'Deutsch']]);
    $post->setTranslation('de', 'meta', ['keep' => true])->save();
    if ($eager) {
        $post->load('translations');
    }
    expect($post->getTranslation('de', 'title'))->toBe('Deutsch');
    $post->removeTranslation('de', 'title');
    expect($post->getTranslation('de', 'title', false))->toBeNull()
        ->and($post->in('de')->title)->toBe('Base')
        ->and($post->getTranslation('de', 'meta'))->toBe(['keep' => true]);

    $post->load('translations');
    $post->removeTranslation('de', 'meta');
    expect($post->getTranslation('de', 'meta', false))->toBeNull()
        ->and($post->getTranslations('de'))->toBe([])
        ->and($post->translations()->where('locale', 'de')->exists())->toBeFalse();
})->with([false, true]);


it('batches translations after localized sorting, including missing locales', function () {
    $class = get_post_class();
    for ($i = 0; $i < 12; $i++) {
        $class::create(['title' => ['en' => "Base $i", 'de' => "Deutsch $i", 'fr' => "Français $i"]]);
    }
    $class::create(['title' => 'Base only']);

    app()->setLocale('de');
    $connection = DB::connection();
    $connection->enableQueryLog();
    $connection->flushQueryLog();
    try {
        $posts = $class::whereNotNull('title')->orderBy('content')->orderByLocale('de', 'title')->get();
        $titles = $posts->map(fn ($post) => $post->title);
        expect($titles)->toHaveCount(13)->toContain('Base only', 'Deutsch 0')
            ->and($posts->map(fn ($post) => $post->in('fr')->title))->toContain('Français 0')
            ->and($connection->getQueryLog())->toHaveCount(2);
    } finally {
        $connection->disableQueryLog();
    }
});

it('preserves explicit eager loading constraints and supports opting out', function () {
    $class = get_post_class();
    $class::create(['title' => ['en' => 'Base', 'de' => 'D', 'fr' => 'F']]);
    $post = $class::with(['translations' => fn ($q) => $q->where('locale', 'de')])
        ->orderByLocale('de', 'title')->firstOrFail();
    expect($post->translations)->toHaveCount(1)
        ->and($post->in('fr')->title)->toBe('Base')
        ->and($class::orderByLocale('de', 'title')->without('translations')->first()->relationLoaded('translations'))
        ->toBeFalse();
});
