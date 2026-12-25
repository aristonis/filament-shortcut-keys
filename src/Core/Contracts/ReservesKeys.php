<?php

namespace Aristonis\FilamentShortcutKeys\Core\Contracts;

use Aristonis\FilamentShortcutKeys\Core\ValueObjects\KeyCombo;

/**
 * A set that owns keys in its pool even on a page where it binds nothing, so other sets sharing the
 * pool never auto-assign them. The table's j and k are the case in point: a header action named
 * "Join" must not take j on a page that happens to have no table.
 *
 * @internal Part of the resolution pipeline, not an extension point: the plugin builds its own sets
 *           and providers, so this may gain methods in a minor release.
 */
interface ReservesKeys
{
    /** @return KeyCombo[] every key the set binds, with the modifiers it is pressed with */
    public function reservedKeys(): array;
}
