<?php

namespace Aristonis\FilamentShortcutKeys\Exceptions;

final class InvalidMapEditException extends \RuntimeException implements ShortcutKeysException
{
    public static function forLetter(string $letter): self
    {
        return new self(
            'A shortcut letter must be one letter from a to z, got: ' . self::quoted($letter),
            10009,
        );
    }

    public static function forTarget(string $target): self
    {
        return new self(
            'A shortcut target must be written as set:name, got: ' . self::quoted($target),
            10009,
        );
    }

    /** The value may come from a request and the message may be logged, so line breaks are escaped. */
    private static function quoted(string $value): string
    {
        return (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }
}
