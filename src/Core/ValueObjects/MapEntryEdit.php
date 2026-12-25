<?php

namespace Aristonis\FilamentShortcutKeys\Core\ValueObjects;

use Aristonis\FilamentShortcutKeys\Exceptions\InvalidMapEditException;

/**
 * The desired state of one override row: a remapped letter, a disabled flag, and an optional custom
 * binding payload. The editor upserts a map's row for the target to exactly this state.
 *
 * Building one checks the letter and the target, because a bad one would be stored and then ignored
 * every time the keymap is resolved, with nothing to say why the key does not work.
 */
final readonly class MapEntryEdit
{
    /**
     * @param  array{selector: string}|array{route: string}|null  $payload  a custom binding's action,
     *                                                                      null for a plain override
     *
     * @throws InvalidMapEditException
     */
    public function __construct(
        public string $target,
        public ?string $letter,
        public bool $disabled,
        public ?array $payload = null,
    ) {
        if (preg_match('/^[^:]+:.+$/sD', $target) !== 1) {
            throw InvalidMapEditException::forTarget($target);
        }

        if ($letter !== null && preg_match('/^[a-z]$/iD', $letter) !== 1) {
            throw InvalidMapEditException::forLetter($letter);
        }
    }
}
