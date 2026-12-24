<?php

use Aristonis\FilamentShortcutKeys\Core\Contracts\NavigationProvider;
use Aristonis\FilamentShortcutKeys\Core\Contracts\SystemMapAuthor;
use Aristonis\FilamentShortcutKeys\Exceptions\AuthoringDeniedException;
use Aristonis\FilamentShortcutKeys\Exceptions\ConfirmationRequiredException;
use Aristonis\FilamentShortcutKeys\Exceptions\EditingLockedException;
use Aristonis\FilamentShortcutKeys\Exceptions\ShortcutKeysException;
use Aristonis\FilamentShortcutKeys\Filament\Pages\ManageShortcuts;
use Aristonis\FilamentShortcutKeys\Filament\Pages\ShortcutReference;
use Aristonis\FilamentShortcutKeys\Tests\Support\Factories\ShortcutMapFactory;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Lang;
use Livewire\Livewire;

/**
 * The locale is registered here and its texts are unlike any shipped one, so a hardcoded string cannot
 * pass by matching a translation.
 */
beforeEach(function () {
    Lang::addLines([
        'shortcut-keys.subheading' => 'ZZ subheading',
        'shortcut-keys.sets.navigation' => 'ZZ navigation',
        'shortcut-keys.overlay.full_reference' => 'ZZ full reference',
        'shortcut-keys.manage.your_maps' => 'ZZ your maps',
        'shortcut-keys.manage.remap' => 'ZZ remap',
        'shortcut-keys.manage.fields.map' => 'ZZ map',
        'shortcut-keys.manage.fields.source' => 'ZZ source',
        'shortcut-keys.manage.fields.target' => 'ZZ target',
        'shortcut-keys.manage.fields.letter' => 'ZZ letter',
        'shortcut-keys.manage.fields.name' => 'ZZ name',
        'shortcut-keys.manage.fields.kind' => 'ZZ kind',
        'shortcut-keys.manage.fields.value' => 'ZZ value',
        'shortcut-keys.manage.edit_preset_confirm' => 'ZZ edit preset confirm',
    ], 'zz', 'filament-shortcut-keys');

    app()->setLocale('zz');
});

it('renders the reference page in the active locale', function () {
    $this->get(ShortcutReference::getUrl())
        ->assertOk()
        ->assertSee('ZZ subheading')
        ->assertSee('ZZ navigation')
        ->assertDontSee('Shortcuts available across this panel.');
});

it('renders the cheatsheet overlay in the active locale', function () {
    $this->get(ShortcutReference::getUrl())
        ->assertOk()
        ->assertSee('ZZ full reference');
});

it('renders the map manager in the active locale', function () {
    config()->set('shortcut-keys.customization', 'personal');
    ShortcutMapFactory::new()->default('admin')->create();

    $this->get(ManageShortcuts::getUrl())
        ->assertOk()
        ->assertSee('ZZ your maps')
        ->assertSee('ZZ remap')
        ->assertDontSee('Available maps');
});

it('labels every edit form field in the active locale', function (string $action) {
    config()->set('shortcut-keys.customization', 'personal');
    config()->set('shortcut-keys.authorize', fn () => true);
    ShortcutMapFactory::new()->default('admin')->create();
    Filament::setCurrentPanel('admin');

    $page = Livewire::test(ManageShortcuts::class)->mountAction($action)->instance();
    $components = $page->getSchema($page->getMountedActionSchemaName())->getComponents();

    expect($components)->not->toBeEmpty();

    foreach ($components as $component) {
        // Several English labels ("Letter", "Name") equal the ones Filament derives from the field
        // name, so only the marker proves that a label came from the translations.
        expect($component->getLabel())->toStartWith('ZZ ');
    }
})->with(['changeActiveMap', 'remap', 'disable', 'reset', 'addCustomBinding', 'clonePreset', 'editPreset']);

it('mirrors the pagination arrows in the injected keymap for a right-to-left panel', function () {
    // Direction comes from Filament's own translations, so a locale this package has no copy for is
    // mirrored too.
    app()->setLocale('ar');

    $html = (string) $this->get('/admin/orders')->assertOk()->getContent();

    $table = collect(injectedKeymap($html))->firstWhere('set', 'table');
    $codes = collect($table['bindings'])->pluck('code', 'target');

    expect(trans('filament-panels::layout.direction'))->toBe('rtl')
        ->and($codes['table:page-next'])->toBe('ArrowLeft')
        ->and($codes['table:page-prev'])->toBe('ArrowRight');
});

/** @return array<string, string> the letter of each navigation target in the injected keymap */
function navigationLetters(string $html): array
{
    $navigation = collect(injectedKeymap($html))->firstWhere('set', 'navigation');

    return collect($navigation['bindings'])->pluck('code', 'target')->all();
}

/** Livewire wraps every Blade conditional in comment markers, which are not part of what users see. */
function visibleMarkup(string $html): string
{
    return preg_replace('/<!--.*?-->/s', '', $html);
}

it('serves the shortcut screens in Arabic', function () {
    app()->setLocale('ar');
    config()->set('shortcut-keys.customization', 'personal');

    $this->get(ShortcutReference::getUrl())
        ->assertOk()
        ->assertSee('اختصارات لوحة المفاتيح')
        ->assertDontSee('Keyboard shortcuts')
        ->assertDontSee('Search shortcuts');

    $this->get(ManageShortcuts::getUrl())
        ->assertOk()
        ->assertSee('إدارة الاختصارات')
        ->assertDontSee('Available maps');
});

it('keeps the letters of its own pages when their names have no latin letter', function () {
    app()->setLocale('en');
    $english = navigationLetters((string) $this->get('/admin')->assertOk()->getContent());

    // The provider keeps one list per request, and the test shares one container across both.
    app()->forgetInstance(NavigationProvider::class);
    app()->setLocale('ar');
    $arabic = navigationLetters((string) $this->get('/admin')->assertOk()->getContent());

    $own = ['navigation:' . ShortcutReference::class, 'navigation:' . ManageShortcuts::class];

    expect($arabic)->toHaveKeys($own)
        ->and(array_intersect_key($arabic, array_flip($own)))
        ->toBe(array_intersect_key($english, array_flip($own)));
});

it('takes the letter of its own pages from a translated name that has latin letters', function () {
    Lang::addLines(['shortcut-keys.nav_label' => 'Zzz'], 'zz', 'filament-shortcut-keys');

    $letters = navigationLetters((string) $this->get('/admin')->assertOk()->getContent());

    expect($letters['navigation:' . ShortcutReference::class])->toBe('KeyZ');
});

it('writes a held combination left to right in every direction', function (string $path, string $row) {
    config()->set('shortcut-keys.modifiers.navigation', ['alt', 'shift']);
    app()->setLocale('ar');

    $html = visibleMarkup((string) $this->get($path)->assertOk()->getContent());

    expect($html)->toMatch('#<span class="' . $row . '"\s+dir="ltr"\s*>\s*<kbd[^>]*>Alt</kbd>\s*<kbd[^>]*>Shift</kbd>\s*<kbd[^>]*>[A-Z]</kbd>\s*</span>#');
})->with([
    'cheatsheet' => ['/admin', 'fsk-keys'],
    'reference page' => ['/admin/shortcut-reference', 'fsk-ref-combo'],
]);

it('lets a sequence follow the direction, so the translated word between the keys reads in order', function (string $path, string $row) {
    app()->setLocale('ar');

    $html = visibleMarkup((string) $this->get($path)->assertOk()->getContent());

    expect($html)->toMatch('#<span class="' . $row . '"\s*>\s*<kbd[^>]*>g</kbd>\s*<span[^>]*>ثم</span>\s*<kbd[^>]*>[a-z]</kbd>\s*</span>#');
})->with([
    'cheatsheet' => ['/admin', 'fsk-keys'],
    'reference page' => ['/admin/shortcut-reference', 'fsk-ref-combo'],
]);

it('explains a refused destination in the active locale', function (string $locale, string $message) {
    app()->setLocale($locale);
    config()->set('shortcut-keys.customization', 'personal');
    Filament::setCurrentPanel('admin');

    Livewire::test(ManageShortcuts::class)
        ->callAction('addCustomBinding', ['name' => 'orders', 'letter' => 'o', 'kind' => 'route', 'value' => 'admin/orders'])
        ->assertNotified($message);
})->with([
    'english' => ['en', 'That destination is not valid. Enter a page path that starts with one /, such as /admin/orders, or a CSS selector for an element on the page.'],
    'arabic' => ['ar', "الوجهة غير صالحة. اكتب مسار صفحة يبدأ بعلامة / واحدة، مثل \u{200E}/admin/orders، أو محدّد CSS لعنصر في الصفحة."],
]);

it('never shows the text of an exception on the manage page', function (ShortcutKeysException $refusal, string $message) {
    app()->setLocale('ar');
    config()->set('shortcut-keys.customization', 'locked');
    config()->set('shortcut-keys.authorize', fn () => true);
    Filament::setCurrentPanel('admin');
    $this->mock(SystemMapAuthor::class)->shouldReceive('createPreset')->andThrow($refusal);

    Livewire::test(ManageShortcuts::class)
        ->callAction('createPreset')
        ->assertNotified($message);
})->with([
    'authoring denied' => [fn () => AuthoringDeniedException::forPanel('admin'), 'ليست لديك صلاحية لتغيير هذه الاختصارات.'],
    'editing locked' => [fn () => EditingLockedException::forPanel('admin'), 'ليست لديك صلاحية لتغيير هذه الاختصارات.'],
    'any other refusal' => [fn () => ConfirmationRequiredException::forSystemMap(1), 'حدث خطأ ما. حاول مرة أخرى.'],
]);
