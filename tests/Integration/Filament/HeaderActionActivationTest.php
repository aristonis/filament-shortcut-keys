<?php

use Aristonis\FilamentShortcutKeys\Tests\Support\Models\Order;
use Aristonis\FilamentShortcutKeys\Tests\Support\Resources\OrderResource;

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

it('leaves a same-tab header action url as a plain navigation', function () {
    $bindings = globalBindingsAt($this, OrderResource::getUrl('index'));

    expect($bindings['global:create']['activation'])->toBe(['kind' => 'navigate', 'url' => OrderResource::getUrl('create')]);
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
