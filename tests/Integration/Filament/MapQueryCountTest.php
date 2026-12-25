<?php

use Aristonis\FilamentShortcutKeys\Core\Contracts\MapEditor;
use Aristonis\FilamentShortcutKeys\Core\ValueObjects\MapEntryEdit;
use Aristonis\FilamentShortcutKeys\Tests\Support\Factories\ShortcutMapFactory;
use Aristonis\FilamentShortcutKeys\Tests\Support\Resources\OrderResource;
use Illuminate\Foundation\Auth\User as AuthUser;
use Illuminate\Support\Facades\DB;

/** How many queries one page view sends to the plugin's tables. */
function mapQueriesOf(Closure $request): int
{
    $queries = 0;
    $counting = true;
    DB::listen(function ($query) use (&$queries, &$counting): void {
        if ($counting && str_contains($query->sql, 'shortcut_map')) {
            $queries++;
        }
    });

    $request();
    $counting = false;

    return $queries;
}

function signInMapOwner(): AuthUser
{
    $user = (new AuthUser)->forceFill(['name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'secret-hash']);
    $user->save();
    test()->actingAs($user);

    return $user;
}

it('loads the active map once per page, whether or not the keymap is cached', function () {
    signInMapOwner();
    ShortcutMapFactory::new()->default('admin')->create();
    $view = fn () => test()->get('/admin/orders')->assertOk();

    // The selection, the map and its entries.
    expect(mapQueriesOf($view))->toBe(3)
        ->and(mapQueriesOf($view))->toBe(3);
});

it('shows a saved change on the next page view', function () {
    $user = signInMapOwner();
    $target = 'navigation:' . OrderResource::class;
    $key = fn (): string => collect(injectedKeymap((string) test()->get('/admin/orders')->assertOk()->getContent()))
        ->flatMap(fn (array $group): array => $group['bindings'])
        ->pluck('code', 'target')[$target];

    expect($key())->toBe('KeyO');

    app(MapEditor::class)->saveEntry($user->getMorphClass(), (string) $user->getKey(), 'admin', new MapEntryEdit($target, 'x', false));

    expect($key())->toBe('KeyX');
});
