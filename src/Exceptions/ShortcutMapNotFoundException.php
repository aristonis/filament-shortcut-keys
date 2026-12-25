<?php

namespace Aristonis\FilamentShortcutKeys\Exceptions;

use Aristonis\FilamentShortcutKeys\Models\ShortcutMap;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * A map id that does not exist, or that the caller may not reach in this panel. The two are reported
 * alike, so an id cannot be used to find out which maps other panels and users have.
 *
 * It stays a ModelNotFoundException because apps already catch that, and Laravel answers it with a 404.
 *
 * @extends ModelNotFoundException<ShortcutMap>
 */
final class ShortcutMapNotFoundException extends ModelNotFoundException implements ShortcutKeysException
{
    public static function inPanel(int $mapId, string $panelId): self
    {
        $exception = new self;
        $exception->setModel(ShortcutMap::class, [$mapId]);
        $exception->message = "No shortcut map {$mapId} is available in panel: {$panelId}";
        $exception->code = 10010;

        return $exception;
    }
}
