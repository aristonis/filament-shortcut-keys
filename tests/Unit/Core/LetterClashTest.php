<?php

use Aristonis\FilamentShortcutKeys\Core\Enums\BindingSource;
use Aristonis\FilamentShortcutKeys\Core\Resolution\LetterClash;
use Aristonis\FilamentShortcutKeys\Core\Resolution\ResolvedGroup;
use Aristonis\FilamentShortcutKeys\Core\Resolution\ResolvedMap;
use Aristonis\FilamentShortcutKeys\Core\ValueObjects\KeyCombo;
use Aristonis\FilamentShortcutKeys\Core\ValueObjects\ModifierScheme;
use Aristonis\FilamentShortcutKeys\Core\ValueObjects\ShortcutBinding;
use Aristonis\FilamentShortcutKeys\Core\ValueObjects\ShortcutTarget;

function sequence(string $letter, string $leader = 'g'): KeyCombo
{
    return new KeyCombo(ModifierScheme::leader($leader), 'Key' . $letter);
}

/** @param  array<string, array{0: string, 1?: BindingSource}>  $letters  navigation target => letter and where it came from */
function mapOf(array $letters): ResolvedMap
{
    $scheme = ModifierScheme::leader('g');
    $bindings = [];
    foreach ($letters as $name => $spec) {
        $bindings[] = new ShortcutBinding(
            new ShortcutTarget('navigation', $name),
            new KeyCombo($scheme, 'Key' . $spec[0]),
            source: $spec[1] ?? BindingSource::CONVENTION,
        );
    }

    return new ResolvedMap([new ResolvedGroup('navigation', $scheme, $bindings)]);
}

it('sees no clash when an automatic letter makes room', function () {
    $clash = LetterClash::between(mapOf(['orders' => ['O'], 'users' => ['U']]), mapOf(['orders' => ['U'], 'users' => ['S']]), 'navigation:orders', sequence('U'));

    expect($clash)->toBeNull();
});

it('names the shortcut that would lose its key', function () {
    $clash = LetterClash::between(mapOf(['orders' => ['X', BindingSource::USER], 'users' => ['U']]), mapOf(['users' => ['X']]), 'navigation:users', sequence('X'));

    expect($clash?->holder?->identity())->toBe('navigation:orders');
});

it('names the shortcut that keeps the key when the changed one would be dropped', function () {
    $orders = ['orders' => ['X', BindingSource::OVERLAY]];

    $clash = LetterClash::between(mapOf([...$orders, 'users' => ['U']]), mapOf($orders), 'navigation:users', sequence('X'));

    expect($clash?->holder?->identity())->toBe('navigation:orders');
});

it('names nobody when the letter is simply out of reach', function () {
    $map = mapOf(['orders' => ['O']]);

    $clash = LetterClash::between($map, $map, 'navigation:orders', sequence('J'));

    expect($clash)->not->toBeNull()
        ->and($clash->holder)->toBeNull();
});

it('looks for the holder only among shortcuts pressed the same way', function () {
    $custom = fn (string $name): ShortcutBinding => new ShortcutBinding(new ShortcutTarget('custom', $name), sequence('O', 'h'), source: BindingSource::USER);
    $group = fn (ShortcutBinding $binding): ResolvedMap => new ResolvedMap([new ResolvedGroup('custom', ModifierScheme::leader('h'), [$binding])]);
    $navigation = mapOf(['orders' => ['O', BindingSource::USER]]);

    $clash = LetterClash::between($navigation->merge($group($custom('docs'))), $navigation->merge($group($custom('docs'))), 'custom:help', sequence('O', 'h'));

    expect($clash?->holder?->identity())->toBe('custom:docs');
});

it('lets an automatic letter give way even when no letter is left for it', function () {
    $clash = LetterClash::between(mapOf(['orders' => ['O'], 'users' => ['U']]), mapOf(['orders' => ['U']]), 'navigation:orders', sequence('U'));

    expect($clash)->toBeNull();
});
