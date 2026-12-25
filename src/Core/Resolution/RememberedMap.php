<?php

namespace Aristonis\FilamentShortcutKeys\Core\Resolution;

use Aristonis\FilamentShortcutKeys\Core\Contracts\MapRepository;
use Aristonis\FilamentShortcutKeys\Core\ValueObjects\MapData;

/**
 * Loads each active map once. One render asks for the same map several times: for the cache key, for
 * the panel-wide shortcuts and for the page's own.
 *
 * Build one per render and drop it. A longer life would serve a map from before an edit.
 *
 * @internal
 */
final class RememberedMap implements MapRepository
{
    /** @var array<string, MapData> */
    private array $loaded = [];

    public function __construct(private readonly MapRepository $maps) {}

    public function activeMap(string $authType, string $authId, string $panelId): MapData
    {
        return $this->loaded[serialize([$authType, $authId, $panelId])] ??= $this->maps->activeMap($authType, $authId, $panelId);
    }
}
