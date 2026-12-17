<?php declare(strict_types=1);

use Rat\Translatable\Tests\Fixtures\Models\SoftPost;
use Rat\Translatable\Tests\Fixtures\Models\Post;
use Rat\Translatable\Tests\Fixtures\Collections\SoftPost as SoftDocument;

it('uses the requested base locale and casts independently of the active locale', function () {
    $post = get_post_class()::create(['title' => ['en' => 'Base', 'de' => 'Deutsch']]);
    $post->locale('de')->setTranslations('en', ['title' => 'New', 'meta' => ['ok' => true]])->save();

    expect($post->fresh()->title)->toBe('New')
        ->and($post->title)->toBe('Deutsch')
        ->and($post->getTranslation('en', 'meta'))->toBe(['ok' => true])
        ->and($post->getTranslation('fr', 'meta'))->toBe(['ok' => true]);
});

it('merges pending values and respects explicit removals before and after saving', function () {
    $post = new (get_post_class())(['title' => 'Base']);
    $post->setTranslations('de', ['title' => 'Hallo', 'meta' => ['x' => 1]]);
    expect($post->in('de')->title)->toBe('Hallo')
        ->and($post->hasLocale('de'))->toBeTrue()
        ->and($post->hasLocale('en'))->toBeTrue()
        ->and($post->hasTranslation('fr', 'title'))->toBeFalse()
        ->and($post->localizations['de']['meta'])->toBe(['x' => 1]);

    $post->removeTranslation('de', 'title');
    $post->save();
    $post->load('translations');
    $post->setTranslation('de', 'title', 'Pending');
    expect($post->getTranslations('de'))->toEqual(['meta' => ['x' => 1], 'title' => 'Pending']);
    $post->removeTranslation('de', 'title');
    $post->save();
    expect($post->fresh()->getTranslations('de'))->toBe(['meta' => ['x' => 1]]);
});

it('forgets persisted and pending locales without removing base attributes', function () {
    $post = get_post_class()::create(['title' => ['en' => 'Base', 'de' => 'D', 'fr' => 'F']]);
    $post->load('translations')->setTranslation('es', 'title', 'E');
    $post->forgetTranslations(['en', 'es', 'fr'])->save();
    expect($post->getTranslations())->toBe(['de' => ['title' => 'D']]);
    $post->setTranslation('de', 'title', 'Pending')->forgetTranslations('de')->save();
    expect($post->hasLocale('de'))->toBeFalse();
    $post->setTranslation('fr', 'title', 'F')->save();
    $post->forgetAllTranslations()->save();
    expect($post->fresh()->getTranslations())->toBe([])->and($post->title)->toBe('Base');
});

it('validates the whole batch before changing any field', function () {
    $post = new (get_post_class())();
    expect(fn () => $post->setTranslations('de', ['title' => 'D', 'content' => 'C']))
        ->toThrow(InvalidArgumentException::class);
    expect($post->hasLocale('de'))->toBeFalse();
});

it('respects serialization visibility even when translations are loaded', function () {
    $post = get_post_class()::create(['title' => ['en' => 'Base', 'de' => 'D']]);
    $post->load('translations')->locale('de')->makeHidden('title');
    expect($post->toArray())->not->toHaveKeys(['translations', 'title']);
    $post->setHidden([])->setVisible(['id']);
    expect($post->toArray())->not->toHaveKey('title');
});

it('restores a dynamic locale after exceptions and recognizes regional tags', function () {
    $post = get_post_class()::create(['title' => [
        'en' => 'Base', 'zh-Hant' => 'Chinese', 'de_DE' => 'Deutsch', 'fil' => 'Filipino',
    ]]);
    expect(fn () => $post->withLocale('de_DE', fn () => throw new LogicException()))
        ->toThrow(LogicException::class);
    app()->setLocale('zh-Hant');
    expect($post->title)->toBe('Chinese')->and($post->in('fil')->title)->toBe('Filipino');
});

it('cleans up on hard delete and preserves translations through soft delete and restore', function () {
    $post = get_post_class()::create(['title' => ['en' => 'Base', 'de' => 'D']]);
    $post->delete();
    expect($post->translations()->count())->toBe(0);

    $soft = get_post_class() === Post::class
        ? new SoftPost()
        : new SoftDocument();
    $soft->title = ['en' => 'Base', 'de' => 'D'];
    $soft->save();
    $soft->delete();
    expect($soft->translations()->count())->toBe(1);
    $soft->restore();
    expect($soft->in('de')->title)->toBe('D');
    $soft->forceDelete();
    expect($soft->translations()->count())->toBe(0);
});

it('keeps independently edited fields when another instance saves', function () {
    $post = get_post_class()::create(['title' => ['en' => 'Base', 'de' => 'D']]);
    $another = $post->fresh()->load('translations');
    $post->setTranslation('de', 'title', 'New')->save();
    $another->setTranslation('de', 'meta', ['x' => 1])->save();
    expect($another->fresh()->getTranslations('de'))->toEqual(['title' => 'New', 'meta' => ['x' => 1]]);
});

it('encrypts translated values for encrypted casts', function () {
    config(['app.key' => str_repeat('k', 32)]);
    $post = get_post_class()::create(['title' => 'Base']);
    $post->mergeCasts(['meta' => 'encrypted:array']);
    $post->setTranslation('de', 'meta', ['secret' => 'private'])->save();
    expect($post->getTranslationModel('de')->strings['meta'])->not->toContain('private')
        ->and($post->getTranslation('de', 'meta'))->toBe(['secret' => 'private']);
    expect(fn () => $post->newQuery()->whereLocale('de', 'meta', 'private'))->toThrow(InvalidArgumentException::class);
});



it('persists and removes translations when model events are muted', function () {
    $post = new (get_post_class())(['title' => ['en' => 'Base', 'de' => 'D']]);
    $post->saveQuietly();
    expect($post->fresh()->in('de')->title)->toBe('D');
    $post->deleteQuietly();
    expect($post->translations()->count())->toBe(0);
});

it('rolls back SQL changes when translation persistence fails', function () {
    if (config('database.default') === 'mongodb') {
        $this->markTestSkipped('Standalone MongoDB has no cross-document transactions.');
    }
    $post = get_post_class()::create(['title' => 'Base']);
    $post->title = 'Changed';
    $post->setTranslation('de', 'title', 'D');
    config(['translatable.translatable_model' => stdClass::class]);
    expect(fn () => $post->save())->toThrow(InvalidArgumentException::class);
    expect($post->fresh()->title)->toBe('Base');
    config(['translatable.translatable_model' => null]);
    $post->save();
    expect($post->fresh()->in('de')->title)->toBe('D');
});

it('uses the parent connection for translations and locale queries', function () {
    $driver = config('database.default');
    config(['database.connections.alternate' => config("database.connections.$driver")]);
    $post = (new (get_post_class())())->setConnection('alternate');
    expect($post->translations()->getRelated()->getConnectionName())->toBe('alternate')
        ->and($post->newQuery()->getConnection()->getName())->toBe('alternate');
});
