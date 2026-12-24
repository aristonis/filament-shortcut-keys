<?php

use Aristonis\FilamentShortcutKeys\Tests\Support\Models\Order;
use Aristonis\FilamentShortcutKeys\Tests\Support\Resources\OrderResource;
use Filament\Facades\Filament;

/** The header-action bindings a page hands the client, keyed by target. */
function globalBindingsAt($test, string $url): array
{
    $html = (string) $test->get($url)->assertOk()->getContent();

    return collect(collect(injectedKeymap($html))->firstWhere('set', 'global')['bindings'])->keyBy('target')->all();
}

it('tells the client to open a header action url in a new tab when the action says so', function () {
    $order = Order::create(['name' => 'Probe order']);

    $bindings = globalBindingsAt($this, OrderResource::getUrl('view', ['record' => $order]));

    expect($bindings['global:print']['activation'])->toBe(['kind' => 'navigate', 'url' => '/print/order', 'newTab' => true])
        ->and($bindings['global:share']['activation'])->toBe(['kind' => 'navigate', 'url' => '/share/order', 'newTab' => true]);
});

it('loads a same-tab header action url in full when the panel is not in SPA mode', function () {
    $order = Order::create(['name' => 'Probe order']);

    $index = globalBindingsAt($this, OrderResource::getUrl('index'));
    $view = globalBindingsAt($this, OrderResource::getUrl('view', ['record' => $order]));

    expect($index['global:create']['activation'])->toBe(['kind' => 'navigate', 'url' => OrderResource::getUrl('create'), 'fullLoad' => true])
        ->and($view['global:invoice']['activation'])->toBe(['kind' => 'navigate', 'url' => '/invoice/order', 'fullLoad' => true]);
});

it('keeps SPA navigation for the urls Filament itself navigates that way', function () {
    Filament::getPanel('admin')->spa()->spaUrlExceptions(['*/invoice/*']);
    $order = Order::create(['name' => 'Probe order']);

    $index = globalBindingsAt($this, OrderResource::getUrl('index'));
    $view = globalBindingsAt($this, OrderResource::getUrl('view', ['record' => $order]));

    expect($index['global:create']['activation'])->toBe(['kind' => 'navigate', 'url' => OrderResource::getUrl('create')])
        ->and($view['global:invoice']['activation'])->toBe(['kind' => 'navigate', 'url' => '/invoice/order', 'fullLoad' => true]);
});

it('gives a header action that posts to its url no key of its own', function () {
    $order = Order::create(['name' => 'Probe order']);

    expect(globalBindingsAt($this, OrderResource::getUrl('view', ['record' => $order])))->not->toHaveKey('global:resend');
});

it('submits the form of a header action that posts to its url once a letter is pinned', function () {
    config()->set('shortcut-keys.overlay', ['global:resend' => ['letter' => 'r']]);
    $order = Order::create(['name' => 'Probe order']);

    $activation = globalBindingsAt($this, OrderResource::getUrl('view', ['record' => $order]))['global:resend']['activation'];

    expect($activation['kind'])->toBe('click')
        ->and($activation['selector'])->toBe('form[method="post"][action="/resend/order?copy=1&note=\\"late\\""] button[type="submit"]:not([aria-disabled="true"])');
});
