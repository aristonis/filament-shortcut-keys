<?php

use Aristonis\FilamentShortcutKeys\Core\Contracts\SystemMapAuthor;
use Aristonis\FilamentShortcutKeys\Filament\Pages\ManageShortcuts;
use Aristonis\FilamentShortcutKeys\Models\ShortcutMap;
use Aristonis\FilamentShortcutKeys\Tests\Support\Factories\ShortcutMapFactory;
use Aristonis\FilamentShortcutKeys\Tests\Support\Resources\OrderResource;
use Aristonis\FilamentShortcutKeys\Tests\Support\Resources\UserResource;
use Livewire\Features\SupportTesting\Testable;

it('renders the manager with the available maps in personal mode', function () {
    config()->set('shortcut-keys.customization', 'personal');
    ShortcutMapFactory::new()->default('admin')->create();

    $this->get(ManageShortcuts::getUrl())
        ->assertOk()
        ->assertSee('Manage shortcuts')
        ->assertSee('Available maps')
        ->assertSee('Default preset');
});

it('shows personal actions but hides authoring actions when the gate denies', function () {
    config()->set('shortcut-keys.customization', 'personal');
    config()->set('shortcut-keys.authorize', null);
    ShortcutMapFactory::new()->default('admin')->create();

    $this->get(ManageShortcuts::getUrl())
        ->assertOk()
        ->assertSee('Remap a shortcut')
        ->assertDontSee('Create preset');
});

it('shows authoring actions but hides personal actions in locked mode with the gate granting', function () {
    config()->set('shortcut-keys.customization', 'locked');
    config()->set('shortcut-keys.authorize', fn () => true);
    ShortcutMapFactory::new()->default('admin')->create();

    $this->get(ManageShortcuts::getUrl())
        ->assertOk()
        ->assertSee('Create preset')
        ->assertDontSee('Remap a shortcut');
});

it('forbids the manager in locked mode when the authoring gate denies', function () {
    config()->set('shortcut-keys.customization', 'locked');
    config()->set('shortcut-keys.authorize', null);
    ShortcutMapFactory::new()->default('admin')->create();

    $this->get(ManageShortcuts::getUrl())->assertForbidden();
});

it('allows the manager in locked mode when the authoring gate grants', function () {
    config()->set('shortcut-keys.customization', 'locked');
    config()->set('shortcut-keys.authorize', fn () => true);
    ShortcutMapFactory::new()->default('admin')->create();

    $this->get(ManageShortcuts::getUrl())->assertOk();
});

it('lets an authorized admin make a preset the panel default', function () {
    config()->set('shortcut-keys.customization', 'locked');
    config()->set('shortcut-keys.authorize', fn () => true);
    Filament\Facades\Filament::setCurrentPanel('admin');
    $preset = ShortcutMapFactory::new()->create(['panel_id' => 'admin']);

    $page = Livewire\Livewire::test(ManageShortcuts::class)
        ->callAction('setDefaultPreset', ['map' => $preset->id, 'confirmed' => true]);

    expect($preset->fresh()->default_marker)->toBe('admin');

    // The page shows the new default in the same request.
    expect(collect($page->viewData('maps'))->where('isDefault', true))->toHaveCount(1);
});

it('lists a preset on the page as soon as it is created', function () {
    config()->set('shortcut-keys.customization', 'locked');
    config()->set('shortcut-keys.authorize', fn () => true);
    Filament\Facades\Filament::setCurrentPanel('admin');

    $page = Livewire\Livewire::test(ManageShortcuts::class);
    $before = count($page->viewData('maps'));

    $page->callAction('createPreset');

    expect($page->viewData('maps'))->toHaveCount($before + 1);
});

it('numbers each preset in the list the same way the forms do', function () {
    config()->set('shortcut-keys.customization', 'locked');
    config()->set('shortcut-keys.authorize', fn () => true);
    Filament\Facades\Filament::setCurrentPanel('admin');
    ShortcutMapFactory::new()->default('admin')->create();
    ShortcutMapFactory::new()->count(2)->create(['panel_id' => 'admin']);

    $labels = collect(Livewire\Livewire::test(ManageShortcuts::class)->viewData('maps'))->pluck('label')->all();

    expect($labels)->toBe(['Default preset', 'Preset 1', 'Preset 2']);
});

function manage(string $action, array $data): Testable
{
    // The provider keeps one list per request, and the test shares one container across several.
    app()->forgetScopedInstances();
    Filament\Facades\Filament::setCurrentPanel('admin');

    return Livewire\Livewire::test(ManageShortcuts::class)->callAction($action, $data);
}

function letterError(Testable $page): string
{
    $page->assertHasFormErrors(['letter']);

    return $page->errors()->first();
}

/** @return array<string, string> target => key, as the panel injects them */
function panelLetters(): array
{
    app()->forgetScopedInstances();

    return collect(injectedKeymap((string) test()->get('/admin')->assertOk()->getContent()))
        ->whereIn('set', ['navigation', 'custom'])
        ->flatMap(fn (array $group): array => $group['bindings'])
        ->pluck('code', 'target')
        ->all();
}

const ORDERS = 'navigation:' . OrderResource::class;
const USERS = 'navigation:' . UserResource::class;

it('accepts only a letter from a to z', function (string $letter) {
    config()->set('shortcut-keys.customization', 'personal');

    manage('remap', ['target' => ORDERS, 'letter' => $letter])->assertHasFormErrors(['letter' => 'regex']);
    manage('addCustomBinding', ['name' => 'help', 'letter' => $letter, 'kind' => 'route', 'value' => '/admin/help'])
        ->assertHasFormErrors(['letter' => 'regex']);

    expect(ShortcutMap::query()->count())->toBe(0);
})->with(['5', '!', 'ش']);

it('refuses a letter another shortcut was given, and names it', function () {
    config()->set('shortcut-keys.customization', 'personal');
    manage('remap', ['target' => ORDERS, 'letter' => 'x'])->assertHasNoFormErrors();
    manage('addCustomBinding', ['name' => 'help', 'letter' => 'y', 'kind' => 'route', 'value' => '/admin/help'])->assertHasNoFormErrors();

    expect(letterError(manage('remap', ['target' => USERS, 'letter' => 'X'])))->toContain('Orders already uses this letter');
    manage('addCustomBinding', ['name' => 'docs', 'letter' => 'x', 'kind' => 'route', 'value' => '/admin/docs'])->assertHasFormErrors(['letter']);
    expect(letterError(manage('remap', ['target' => USERS, 'letter' => 'y'])))->toContain('help already uses this letter');

    expect(panelLetters())->toMatchArray([ORDERS => 'KeyX', USERS => 'KeyU', 'custom:help' => 'KeyY'])
        ->not->toHaveKey('custom:docs');
});

it('still takes a letter a page only has automatically, and moves that page', function () {
    config()->set('shortcut-keys.customization', 'personal');

    manage('remap', ['target' => ORDERS, 'letter' => 'u'])->assertHasNoFormErrors();

    expect(panelLetters()[ORDERS])->toBe('KeyU')
        ->and(panelLetters()[USERS])->not->toBe('KeyU');
});

it('lets an admin save the letter a shortcut already has', function () {
    config()->set('shortcut-keys.customization', 'personal');

    manage('remap', ['target' => ORDERS, 'letter' => 'x'])->assertHasNoFormErrors();
    manage('remap', ['target' => ORDERS, 'letter' => 'x'])->assertHasNoFormErrors();
});

it('refuses a letter the table keys hold when navigation is on single keys', function () {
    config()->set('shortcut-keys.customization', 'personal');
    manage('remap', ['target' => ORDERS, 'letter' => 'j'])->assertHasNoFormErrors();

    config()->set('shortcut-keys.modifiers', ['navigation' => [], 'custom' => [], 'table' => [], 'global' => ['alt'], 'row-action' => ['alt']]);

    expect(letterError(manage('remap', ['target' => USERS, 'letter' => 'k'])))->toContain('This shortcut cannot use that letter');
});

it('refuses a letter the config pins to another shortcut, until that one is moved', function () {
    config()->set('shortcut-keys.customization', 'personal');
    config()->set('shortcut-keys.overlay', [USERS => ['letter' => 'z']]);

    expect(letterError(manage('remap', ['target' => ORDERS, 'letter' => 'z'])))->toContain('Users already uses this letter');
    manage('remap', ['target' => USERS, 'letter' => 'w'])->assertHasNoFormErrors();
    manage('remap', ['target' => ORDERS, 'letter' => 'z'])->assertHasNoFormErrors();
});

it('checks a preset against its own letters', function () {
    config()->set('shortcut-keys.customization', 'personal');
    config()->set('shortcut-keys.authorize', fn () => true);
    manage('remap', ['target' => USERS, 'letter' => 'q'])->assertHasNoFormErrors();
    $preset = ShortcutMapFactory::new()->create(['panel_id' => 'admin']);
    $edit = fn (string $target, string $letter): Testable => manage('editPreset', ['map' => $preset->id, 'target' => $target, 'letter' => $letter, 'confirmed' => true]);

    $edit(ORDERS, 'x')->assertHasNoFormErrors();
    expect(letterError($edit(USERS, 'x')))->toContain('Orders already uses this letter');
    $edit(USERS, '5')->assertHasFormErrors(['letter' => 'regex']);
    // Q belongs to the admin's own map, which the preset has nothing to do with.
    $edit(ORDERS, 'q')->assertHasNoFormErrors();

    expect($preset->entries()->pluck('letter', 'target')->all())->toBe([ORDERS => 'q']);
});

it('checks a custom shortcut against the ones pressed the same way', function () {
    config()->set('shortcut-keys.customization', 'personal');
    config()->set('shortcut-keys.modifiers', ['navigation' => ['g'], 'custom' => ['h']]);
    $add = fn (string $name, string $letter): Testable => manage('addCustomBinding', ['name' => $name, 'letter' => $letter, 'kind' => 'route', 'value' => '/admin/' . $name]);

    // Orders has O after g, which leaves O after h free.
    $add('help', 'o')->assertHasNoFormErrors();
    expect(letterError($add('docs', 'o')))->toContain('help already uses this letter');

    expect(panelLetters())->toMatchArray([ORDERS => 'KeyO', 'custom:help' => 'KeyO']);
});

it('leaves out a shortcut the config turned off, which no letter can bring back', function () {
    config()->set('shortcut-keys.customization', 'personal');
    config()->set('shortcut-keys.overlay', [USERS => ['disabled' => true]]);

    manage('remap', ['target' => USERS, 'letter' => 'x'])->assertHasFormErrors(['target']);
});

it('edits a preset in a store that cannot be read back, without the letter check', function () {
    config()->set('shortcut-keys.customization', 'locked');
    config()->set('shortcut-keys.authorize', fn () => true);
    $preset = ShortcutMapFactory::new()->create(['panel_id' => 'admin']);
    $store = $this->mock(SystemMapAuthor::class);
    $store->shouldReceive('saveEntry')->once()->andReturn($preset->id);

    manage('editPreset', ['map' => $preset->id, 'target' => ORDERS, 'letter' => 'x', 'confirmed' => true])->assertHasNoFormErrors();
});
