<?php

namespace Aristonis\FilamentShortcutKeys\Core\Resolution;

use Aristonis\FilamentShortcutKeys\Core\Enums\BindingSource;
use Aristonis\FilamentShortcutKeys\Core\ValueObjects\KeyCombo;
use Aristonis\FilamentShortcutKeys\Core\ValueObjects\ShortcutBinding;
use Aristonis\FilamentShortcutKeys\Core\ValueObjects\ShortcutTarget;

/**
 * Why a letter would not work for a shortcut. Found by comparing the keymap before and after the change,
 * so it can never disagree with how keys are really handed out.
 *
 * @internal
 */
final readonly class LetterClash
{
    /** @param  ShortcutTarget|null  $holder  the shortcut that has the letter, or null when no shortcut may take it */
    private function __construct(public ?ShortcutTarget $holder) {}

    /**
     * A shortcut whose letter was chosen, by a user or in the config, must keep it. One with an automatic
     * letter gives way, even when the pool is full and no letter is left for it.
     *
     * @param  string  $target  identity of the shortcut being changed
     * @param  KeyCombo  $wanted  the key it should get
     */
    public static function between(ResolvedMap $before, ResolvedMap $after, string $target, KeyCombo $wanted): ?self
    {
        $changed = self::byIdentity($after);
        $chosen = array_filter(
            self::byIdentity($before),
            fn (ShortcutBinding $binding, string $identity): bool => $identity !== $target && $binding->source !== BindingSource::CONVENTION,
            ARRAY_FILTER_USE_BOTH,
        );

        $lost = array_diff_key($chosen, $changed);
        $isGranted = self::isOn($changed[$target] ?? null, $wanted);

        if ($isGranted && $lost === []) {
            return null;
        }

        $holders = $lost ?: array_filter($chosen, fn (ShortcutBinding $binding): bool => self::isOn($binding, $wanted));

        return new self(array_values($holders)[0]->target ?? null);
    }

    private static function isOn(?ShortcutBinding $binding, KeyCombo $key): bool
    {
        return $binding?->keyCombo?->code === $key->code
            && $binding->keyCombo->modifiers->toString() === $key->modifiers->toString();
    }

    /** @return array<string, ShortcutBinding> */
    private static function byIdentity(ResolvedMap $map): array
    {
        $bindings = [];
        foreach ($map->groups() as $group) {
            foreach ($group->bindings as $binding) {
                $bindings[$binding->target->identity()] = $binding;
            }
        }

        return $bindings;
    }
}
