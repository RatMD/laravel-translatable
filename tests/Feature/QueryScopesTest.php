<?php

it('filters using whereLocale() scope', function () {
    $a = get_post_class()::create(['title' => 'Hello']);
    $b = get_post_class()::create(['title' => 'World']);

    $a->setTranslation('de', 'title', 'Hallo')->save();
    $b->setTranslation('de', 'title', 'Welt')->save();

    $hits = get_post_class()::whereLocale('de', 'title', 'Hallo')->pluck('id')->all();
    expect($hits)->toContain($a->id)->not()->toContain($b->id);
});

it('sorts using orderByLocale() scope', function () {
    $a = get_post_class()::create(['title' => 'B-en']);
    $b = get_post_class()::create(['title' => 'C-en']);
    $c = get_post_class()::create(['title' => 'A-en']);

    $b->setTranslation('de', 'title', 'Apfel')->save();
    $c->setTranslation('de', 'title', 'Zebra')->save();

    $ordered = get_post_class()::orderByLocale('de', 'title', 'ASC')->pluck('title')->all();
    expect($ordered)->toBe(['C-en', 'B-en', 'A-en']);
});

it('works using whereHasLocale() and whereMissingLocale() scopes', function () {
    $a = get_post_class()::create(['title' => 'Hello']);
    $b = get_post_class()::create(['title' => 'World']);

    $a->setTranslation('de', 'title', 'Hallo')->save();

    $hasDe = get_post_class()::whereHasLocale('de')->pluck('id')->all();
    $missingDe = get_post_class()::whereMissingLocale('de')->pluck('id')->all();

    expect($hasDe)->toContain($a->id)->not()->toContain($b->id);
    expect($missingDe)->toContain($b->id)->not()->toContain($a->id);
});


it('groups any-locale matches and allows restriction to specific languages', function () {
    $class = get_post_class();
    $class::create(['title' => 'Search', 'content' => 'private']);
    $class::create(['title' => ['en' => 'Other', 'de' => 'Search'], 'content' => 'public']);
    $class::create(['title' => ['en' => 'Third', 'fr' => 'Search'], 'content' => 'private']);

    expect($class::whereAnyLocale('title', 'Search')->count())->toBe(3)
        ->and($class::where('content', 'public')->whereAnyLocale('title', 'Search')->count())->toBe(1)
        ->and($class::whereAnyLocale('title', 'Search', ['fr'])->count())->toBe(1)
        ->and($class::whereAnyLocale('title', 'Search', ['en', 'fr'])->count())->toBe(2)
        ->and($class::whereAnyLocale('title', 'Search', [])->count())->toBe(0)
        ->and($class::whereLocale('en', 'title', 'Search')->count())->toBe(1)
        ->and($class::whereHasLocale('en')->count())->toBe(3)
        ->and($class::whereMissingLocale('en')->count())->toBe(0);
});

it('composes locale ordering with filtering, pagination, projection and a second sort', function () {
    $class = get_post_class();
    $class::create(['title' => ['en' => 'Z', 'de' => 'A', 'fr' => 'D'], 'content' => 'yes']);
    $class::create(['title' => ['en' => 'B', 'de' => 'A', 'fr' => 'E'], 'content' => 'yes']);
    $class::create(['title' => 'C', 'content' => 'yes']);
    $class::create(['title' => '0', 'content' => 'no']);
    $query = $class::select('title')->whereMissingLocale('es')
        ->orderByLocale('de', 'title')->where('content', 'yes')->orderByLocale('fr', 'title', 'desc');

    // Both rows sort as "A" in German. Only the French order breaks the tie.
    $ascending = (clone $query)->reorder()->orderByLocale('de', 'title')->orderByLocale('fr', 'title');
    expect($ascending->get()->pluck('title')->all())->toBe(['Z', 'B', 'C']);

    $page = (clone $query)->paginate(1, ['*'], 'page', 2);
    expect($page->total())->toBe(3)
        ->and($page->first()->title)->toBe('Z')
        ->and($page->first()->getAttributes())->not->toHaveKey('content')
        ->and($query->get()->pluck('title')->all())->toBe(['B', 'Z', 'C']);
});

it('rejects invalid keys and directions before querying', function () {
    $class = get_post_class();
    foreach (['content', 'title.bad', "title'", ''] as $key) {
        expect(fn () => $class::whereLocale('de', $key, 'A'))->toThrow(InvalidArgumentException::class)
            ->and(fn () => $class::whereAnyLocale($key, 'A'))->toThrow(InvalidArgumentException::class)
            ->and(fn () => $class::orderByLocale('de', $key))->toThrow(InvalidArgumentException::class);
    }
    expect(fn () => $class::orderByLocale('de', 'title', 'invalid'))->toThrow(InvalidArgumentException::class);
});
