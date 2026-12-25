<?php

namespace Aristonis\FilamentShortcutKeys\Exceptions;

final class SystemMapPayloadNotAllowedException extends \RuntimeException implements ShortcutKeysException
{
    public static function forTarget(string $target): self
    {
        return new self(
            "Editing a system map supports remap and disable only; a custom-binding payload is not permitted (target: {$target})",
            10007,
        );
    }
}
