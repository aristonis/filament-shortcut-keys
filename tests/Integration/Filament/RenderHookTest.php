<?php

use Aristonis\FilamentShortcutKeys\Core\ValueObjects\MapEntryEdit;
use Aristonis\FilamentShortcutKeys\Filament\Pages\ManageShortcuts;
use Aristonis\FilamentShortcutKeys\Persistence\EloquentSystemMapAuthor;
use Aristonis\FilamentShortcutKeys\Tests\Support\Pages\AuditLog;
use Aristonis\FilamentShortcutKeys\Tests\Support\Pages\UsageReport;
use Aristonis\FilamentShortcutKeys\Tests\Support\Resources\OrderResource;
use Aristonis\FilamentShortcutKeys\Tests\Support\Resources\UserResource;
use Illuminate\Foundation\Auth\User as AuthUser;

it('injects the resolved keymap as a JSON script block on a panel page', function () {
    $html = (string) $this->get('/admin')->assertOk()->getContent();

    $map = injectedKeymap($html);

    expect($map)->toBeArray()->not->toBeEmpty();

    $navigation = collect($map)->firstWhere('set', 'navigation');

    expect($navigation)->not->toBeNull()
        ->and($navigation['bindings'])->not->toBeEmpty();
});

it('binds a navigation shortcut for each registered resource', function () {
    $html = (string) $this->get('/admin')->assertOk()->getContent();

    $navigation = collect(injectedKeymap($html))->firstWhere('set', 'navigation');
    $targets = array_column($navigation['bindings'], 'target');

    expect($targets)->toContain('navigation:' . OrderResource::class);
});

it('gives a visible item its own letter even when a hidden page shares the first letter', function () {
    $navigation = collect(injectedKeymap((string) $this->get('/admin')->assertOk()->getContent()))
        ->firstWhere('set', 'navigation');
    $users = collect($navigation['bindings'])->firstWhere('target', 'navigation:' . UserResource::class);

    expect($users['code'])->toBe('KeyU')
        ->and(array_column($navigation['bindings'], 'target'))->not->toContain('navigation:' . UsageReport::class);
});

it('still renders the panel when an included hidden page has no url without parameters', function () {
    config()->set('shortcut-keys.navigation.include_hidden', true);

    $navigation = collect(injectedKeymap((string) $this->get('/admin')->assertOk()->getContent()))
        ->firstWhere('set', 'navigation');

    expect(array_column($navigation['bindings'], 'target'))->toContain('navigation:' . UsageReport::class);
});

it('gives a hidden page a key when the overlay pins it a letter', function () {
    config()->set('shortcut-keys.overlay', ['navigation:' . UsageReport::class => ['letter' => 'r']]);

    $navigation = collect(injectedKeymap((string) $this->get('/admin')->assertOk()->getContent()))
        ->firstWhere('set', 'navigation');
    $report = collect($navigation['bindings'])->firstWhere('target', 'navigation:' . UsageReport::class);

    expect($report['code'] ?? null)->toBe('KeyR');
});

it('letters a page by what each admin sees in the sidebar, and never serves one admin the map of another', function () {
    $targetsFor = function (int $id): array {
        app()->forgetScopedInstances();
        $this->actingAs((new AuthUser)->forceFill(['id' => $id, 'name' => "Admin $id"]));
        $navigation = collect(injectedKeymap((string) $this->get('/admin')->assertOk()->getContent()))
            ->firstWhere('set', 'navigation');

        return array_column($navigation['bindings'], 'target');
    };

    expect($targetsFor(1))->toContain('navigation:' . AuditLog::class)
        ->and($targetsFor(2))->not->toContain('navigation:' . AuditLog::class);
});

it('keeps a page the current user cannot open in the keymap', function () {
    // The manager refuses this visitor, but the keymap is public by design: it is built from every
    // registered page so all users share one cacheable map. Access is enforced when the key fires.
    config()->set('shortcut-keys.customization', 'locked');
    config()->set('shortcut-keys.authorize', null);

    $this->get(ManageShortcuts::getUrl())->assertForbidden();

    $navigation = collect(injectedKeymap((string) $this->get('/admin')->assertOk()->getContent()))
        ->firstWhere('set', 'navigation');

    expect(array_column($navigation['bindings'], 'target'))
        ->toContain('navigation:' . ManageShortcuts::class);
});

it('carries the handler and a navigate activation on each navigation binding', function () {
    $html = (string) $this->get('/admin')->assertOk()->getContent();

    $navigation = collect(injectedKeymap($html))->firstWhere('set', 'navigation');
    $binding = collect($navigation['bindings'])->firstWhere('target', 'navigation:' . OrderResource::class);

    expect($navigation['handler'])->toBe('navigation')
        ->and($binding['code'])->toStartWith('Key')
        ->and($binding['activation']['kind'])->toBe('navigate')
        ->and($binding['activation']['url'])->toContain('/admin');
});

it('injects the cheatsheet overlay with the resolved shortcuts and a reference link', function () {
    $html = (string) $this->get('/admin')->assertOk()->getContent();

    expect($html)
        ->toContain('id="filament-shortcut-keys-cheatsheet"')
        ->toContain('Navigation')
        ->toContain('shortcut-reference');
});

/** Elements inside the cheatsheet that an XPath expression finds. */
function cheatsheetNodes(string $html, string $path): DOMNodeList
{
    $document = new DOMDocument;

    // libxml does not know HTML5 elements or Alpine attributes, and reads both correctly anyway.
    libxml_use_internal_errors(true);
    $document->loadHTML('<?xml encoding="UTF-8">' . $html);
    libxml_clear_errors();

    return (new DOMXPath($document))->query("//*[@id='filament-shortcut-keys-cheatsheet']" . $path);
}

it('renders the cheatsheet in the modal the client drives', function () {
    $html = (string) $this->get('/admin')->assertOk()->getContent();

    // The client opens it by id, reads the open state from its class, and closes it from its backdrop.
    expect(cheatsheetNodes($html, "[contains(@class, 'fi-modal')][@role='dialog']"))->toHaveCount(1)
        ->and(cheatsheetNodes($html, "//*[contains(concat(' ', normalize-space(@class), ' '), ' fi-modal-window-ctn ')]"))->toHaveCount(1)
        ->and($html)->toContain("'fi-modal-open': isOpen");
});

it('hears about modals through events the installed Filament still sends', function () {
    // Missing the close event would leave the page behind the cheatsheet out of reach.
    $script = (string) file_get_contents(dirname(__DIR__, 3) . '/vendor/filament/support/dist/index.js');

    expect($script)->toContain('x-modal-opened')->toContain('modal-closed');
});

it('gives the cheatsheet a filter box and a place to say nothing matched', function () {
    $html = (string) $this->get('/admin')->assertOk()->getContent();

    expect(cheatsheetNodes($html, "//input[@data-fsk-filter][@type='search'][@autofocus][@aria-label='Search shortcuts']"))->toHaveCount(1)
        ->and(cheatsheetNodes($html, "//*[@role='status'][@data-fsk-no-matches='No shortcuts match your search.']"))->toHaveCount(1);
});

it('gives every cheatsheet row a label the filter can read', function () {
    $html = (string) $this->get('/admin')->assertOk()->getContent();

    $rows = cheatsheetNodes($html, "//*[@class='fsk-row']");

    expect($rows->count())->toBeGreaterThan(0)
        ->and(cheatsheetNodes($html, "//*[@class='fsk-row']/*[@data-fsk-label][normalize-space()]"))->toHaveCount($rows->count());
});

it('puts no colour of its own in the cheatsheet', function () {
    $view = (string) file_get_contents(dirname(__DIR__, 3) . '/resources/views/overlay.blade.php');

    expect($view)->not->toMatch('/#[0-9a-f]{6}\b/i');
});

it('labels a page action in the overlay by its action label', function () {
    $html = (string) $this->get('/admin/orders')->assertOk()->getContent();

    // The overlay sits at the end of the page, so anything after its marker is its own content;
    // the "export" header action must appear there by its resolved label, not just the raw name.
    $overlay = substr($html, (int) strpos($html, 'id="filament-shortcut-keys-cheatsheet"'));

    expect($overlay)
        ->toContain('Actions')
        ->toContain('Export');
});

it('tells the client a navigation key waits for the g leader and needs no held modifier', function () {
    $navigation = collect(injectedKeymap((string) $this->get('/admin')->assertOk()->getContent()))
        ->firstWhere('set', 'navigation');

    expect($navigation['modifier'])->toBe('')
        ->and($navigation['leader'])->toBe('KeyG');
});

it('serves a fresh keymap after the modifiers config changes', function () {
    $this->get('/admin')->assertOk();

    config()->set('shortcut-keys.modifiers.navigation', ['alt', 'shift']);

    $navigation = collect(injectedKeymap((string) $this->get('/admin')->assertOk()->getContent()))
        ->firstWhere('set', 'navigation');

    expect($navigation['modifier'])->toBe('alt+shift')
        ->and($navigation['leader'])->toBeNull();
});

it('writes a g shortcut in the cheatsheet as g then the letter', function () {
    // Livewire wraps every Blade conditional in comment markers, which are not part of what users see.
    $html = preg_replace('/<!--.*?-->/s', '', (string) $this->get('/admin')->assertOk()->getContent());

    expect($html)->toMatch('#<kbd>g</kbd>\\s*<span class="fsk-then">then</span>\\s*<kbd>[a-z]</kbd>#');
});

it('serves the panel default map to an admin with no map of their own in locked mode', function () {
    config()->set('shortcut-keys.customization', 'locked');
    $author = new EloquentSystemMapAuthor;
    $preset = $author->createPreset('admin');
    $author->saveEntry('admin', $preset, new MapEntryEdit('navigation:' . OrderResource::class, 'x', false));
    $author->makeDefault('admin', $preset);

    $navigation = collect(injectedKeymap((string) $this->get('/admin')->assertOk()->getContent()))->firstWhere('set', 'navigation');
    $orders = collect($navigation['bindings'])->firstWhere('target', 'navigation:' . OrderResource::class);

    expect($orders['code'])->toBe('KeyX');
});
