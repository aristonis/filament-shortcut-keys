<?php

use Aristonis\FilamentShortcutKeys\Core\Enums\MapType;
use Aristonis\FilamentShortcutKeys\Exceptions\ShortcutKeysException;
use Aristonis\FilamentShortcutKeys\Exceptions\ShortcutMapNotFoundException;
use Aristonis\FilamentShortcutKeys\Models\ShortcutMapSelection;
use Aristonis\FilamentShortcutKeys\Persistence\EloquentMapCatalog;
use Aristonis\FilamentShortcutKeys\Tests\Support\Factories\ShortcutMapFactory;
use Aristonis\FilamentShortcutKeys\Tests\Support\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;

function catalogUser(): User
{
    return User::create([
        'name' => 'Owner',
        'email' => uniqid('catalog_', true) . '@example.test',
        'password' => 'secret-hash',
    ]);
}

it('lists the panel system presets and the owner\'s own custom map, and nothing else', function () {
    $user = catalogUser();
    $other = catalogUser();

    $default = ShortcutMapFactory::new()->default('admin')->create();
    $preset = ShortcutMapFactory::new()->create(['panel_id' => 'admin']);
    $mine = ShortcutMapFactory::new()->custom()->ownedBy($user)->create(['panel_id' => 'admin']);
    ShortcutMapFactory::new()->custom()->ownedBy($other)->create(['panel_id' => 'admin']);   // another user's
    ShortcutMapFactory::new()->create(['panel_id' => 'reports']);                              // another panel

    $summaries = (new EloquentMapCatalog)->available($user->getMorphClass(), (string) $user->getKey(), 'admin');

    expect(collect($summaries)->pluck('id')->all())->toEqualCanonicalizing([$default->id, $preset->id, $mine->id]);
});

it('marks the default preset active when the owner has made no selection', function () {
    $user = catalogUser();
    $default = ShortcutMapFactory::new()->default('admin')->create();
    $preset = ShortcutMapFactory::new()->create(['panel_id' => 'admin']);

    $summaries = collect((new EloquentMapCatalog)->available($user->getMorphClass(), (string) $user->getKey(), 'admin'));

    expect($summaries->firstWhere('id', $default->id))->toMatchObject(['isActive' => true, 'isDefault' => true, 'type' => MapType::SYSTEM])
        ->and($summaries->firstWhere('id', $preset->id))->toMatchObject(['isActive' => false, 'isDefault' => false]);
});

it('marks the explicitly selected map active instead of the default', function () {
    $user = catalogUser();
    $default = ShortcutMapFactory::new()->default('admin')->create();
    $preset = ShortcutMapFactory::new()->create(['panel_id' => 'admin']);

    $catalog = new EloquentMapCatalog;
    $catalog->select($user->getMorphClass(), (string) $user->getKey(), 'admin', $preset->id);

    $summaries = collect($catalog->available($user->getMorphClass(), (string) $user->getKey(), 'admin'));

    expect($summaries->firstWhere('id', $preset->id)->isActive)->toBeTrue()
        ->and($summaries->firstWhere('id', $default->id)->isActive)->toBeFalse();
});

it('replaces an existing selection rather than adding a second', function () {
    $user = catalogUser();
    $a = ShortcutMapFactory::new()->create(['panel_id' => 'admin']);
    $b = ShortcutMapFactory::new()->create(['panel_id' => 'admin']);
    $catalog = new EloquentMapCatalog;

    $catalog->select($user->getMorphClass(), (string) $user->getKey(), 'admin', $a->id);
    $catalog->select($user->getMorphClass(), (string) $user->getKey(), 'admin', $b->id);

    expect(ShortcutMapSelection::query()->count())->toBe(1)
        ->and(ShortcutMapSelection::query()->value('map_id'))->toBe($b->id);
});

it('refuses to select a map from another panel', function () {
    $user = catalogUser();
    $foreign = ShortcutMapFactory::new()->create(['panel_id' => 'reports']);

    expect(fn () => (new EloquentMapCatalog)->select($user->getMorphClass(), (string) $user->getKey(), 'admin', $foreign->id))
        ->toThrow(ModelNotFoundException::class);
});

it('refuses to select another user\'s custom map', function () {
    $user = catalogUser();
    $other = catalogUser();
    $theirs = ShortcutMapFactory::new()->custom()->ownedBy($other)->create(['panel_id' => 'admin']);

    expect(fn () => (new EloquentMapCatalog)->select($user->getMorphClass(), (string) $user->getKey(), 'admin', $theirs->id))
        ->toThrow(ModelNotFoundException::class);
});

it('reports a map the owner cannot select with the package exception', function () {
    $user = catalogUser();
    $foreign = ShortcutMapFactory::new()->create(['panel_id' => 'reports']);

    expect(fn () => (new EloquentMapCatalog)->select($user->getMorphClass(), (string) $user->getKey(), 'admin', $foreign->id))
        ->toThrow(ShortcutMapNotFoundException::class);
    expect(is_a(ShortcutMapNotFoundException::class, ShortcutKeysException::class, true))->toBeTrue();
});
