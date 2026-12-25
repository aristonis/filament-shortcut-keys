<?php

namespace Aristonis\FilamentShortcutKeys\Core\Resolution;

use Aristonis\FilamentShortcutKeys\Core\Contracts\MapRepository;
use Aristonis\FilamentShortcutKeys\Core\Enums\MapType;
use Aristonis\FilamentShortcutKeys\Core\ValueObjects\MapData;

/**
 * Overrides that are not stored, so a change can be resolved before it is saved.
 *
 * @internal
 */
final readonly class DraftMap implements MapRepository
{
    /** @param  array<string, array<string, mixed>>  $entries  target identity => override */
    public function __construct(private array $entries) {}

    public function activeMap(string $authType, string $authId, string $panelId): MapData
    {
        return new MapData(MapType::CUSTOM, $this->entries, 0);
    }
}
