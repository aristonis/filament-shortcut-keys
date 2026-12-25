<?php

namespace Aristonis\FilamentShortcutKeys\Core\Contracts;

/**
 * Reads back a system preset's overrides, so the manage page can check a letter against that preset. Optional:
 * a {@see SystemMapAuthor} that does not implement it still works, and its letters are saved unchecked.
 */
interface PresetReader
{
    /** @return array<string, array<string, mixed>> overrides by target identity; empty when the panel has no such preset */
    public function presetEntries(string $panelId, int $mapId): array;
}
