<?php

namespace Aristonis\FilamentShortcutKeys\Exceptions;

final class InvalidCustomBindingException extends \RuntimeException implements ShortcutKeysException
{
    public static function forReason(string $reason): self
    {
        return new self(
            "Invalid custom binding: {$reason}",
            10004,
        );
    }
}
