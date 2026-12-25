<?php

use Aristonis\FilamentShortcutKeys\Core\ValueObjects\MapEntryEdit;
use Aristonis\FilamentShortcutKeys\Filament\Pages\ShortcutReference;
use Aristonis\FilamentShortcutKeys\FilamentShortcutKeysPlugin;
use Aristonis\FilamentShortcutKeys\Persistence\EloquentSystemMapAuthor;
use Filament\Facades\Filament;
use Filament\Panel;

it('renders the panel-wide shortcut reference with the navigation group', function () {
    $this->get(ShortcutReference::getUrl())
        ->assertOk()
        ->assertSee('Keyboard shortcuts')
        ->assertSee('Navigation');
});

it('lists a registered resource and omits the per-page actions', function () {
    $html = (string) $this->get(ShortcutReference::getUrl())->assertOk()->getContent();

    // Header actions change from page to page, so they stay in the ? cheatsheet.
    expect($html)
        ->toContain('Orders')
        ->not->toContain('Export');
});

it('lists the table keys and the row-action letters, which are the same on every table', function () {
    $this->get(ShortcutReference::getUrl())
        ->assertOk()
        ->assertSeeInOrder(['Table', 'Search', '/', 'Start or move the row cursor down', 'J'])
        ->assertSeeInOrder(['Row actions', 'Approve', 'Reject']);
});

it('shows a row action on the key the panel default map gives it', function () {
    $author = new EloquentSystemMapAuthor;
    $preset = $author->createPreset('admin');
    $author->saveEntry('admin', $preset, new MapEntryEdit('row-action:approve', 'x', false));
    $author->makeDefault('admin', $preset);

    $this->get(ShortcutReference::getUrl())
        ->assertOk()
        ->assertSeeInOrder(['Approve', 'X', 'Reject']);
});

it('keeps the edit and delete keys in the list, which describes every table', function () {
    $this->get(ShortcutReference::getUrl())
        ->assertOk()
        ->assertSeeInOrder(['Table', 'Enter', 'Delete', 'Select all rows on the page', 'Shift', 'A', 'Open the filters', 'Shift', 'F', 'Row actions']);
});

/** The sidebar alone: the cheatsheet links to the reference page from the same document. */
function sidebar(string $html): string
{
    preg_match('/<nav[^>]*fi-sidebar-nav.*?<\/nav>/s', $html, $match);

    return $match[0];
}

it('shows the reference page in the sidebar by default', function () {
    expect(sidebar((string) $this->get('/admin')->assertOk()->getContent()))->toContain(ShortcutReference::getUrl());
});

it('leaves the sidebar when the plugin is told not to register navigation', function () {
    FilamentShortcutKeysPlugin::get()->registerNavigation(false);

    $html = (string) $this->get('/admin')->assertOk()->getContent();

    expect(sidebar($html))->toContain('/admin/orders')
        ->not->toContain(ShortcutReference::getUrl())
        ->and($html)->toContain(ShortcutReference::getUrl());
    $this->get(ShortcutReference::getUrl())->assertOk();
});

it('gives up its letter with its sidebar entry, unless the overlay pins one', function () {
    $target = 'navigation:' . ShortcutReference::class;
    $targets = fn (): array => collect(injectedKeymap((string) $this->get('/admin')->assertOk()->getContent()))
        ->firstWhere('set', 'navigation')['bindings'];
    FilamentShortcutKeysPlugin::get()->registerNavigation(false);

    expect(array_column($targets(), 'target'))->not->toContain($target);

    app()->forgetScopedInstances();
    config()->set('shortcut-keys.overlay', [$target => ['letter' => 'k']]);

    expect(array_column($targets(), 'code', 'target'))->toHaveKey($target, 'KeyK');
});

it('can be asked about its sidebar entry on a panel without the plugin, or on none', function (?Panel $panel) {
    Filament::setCurrentPanel($panel);

    expect(ShortcutReference::shouldRegisterNavigation())->toBeTrue();
})->with([
    'a panel without the plugin' => [fn () => Panel::make()->id('plain')],
    'no panel' => [null],
]);

it('leaves the sidebar when the host extends the plugin under an id of its own', function () {
    $plugin = new class extends FilamentShortcutKeysPlugin
    {
        public function getId(): string
        {
            return 'my-keys';
        }
    };
    app()->bind(FilamentShortcutKeysPlugin::class, $plugin::class);
    Filament::setCurrentPanel(Panel::make()->id('custom')->plugin($plugin->registerNavigation(false)));

    expect(ShortcutReference::shouldRegisterNavigation())->toBeFalse();
});
