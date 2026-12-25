<?php

namespace Aristonis\FilamentShortcutKeys\Persistence;

use Aristonis\FilamentShortcutKeys\Models\ShortcutMap;
use Aristonis\FilamentShortcutKeys\Models\ShortcutMapEntry;

/**
 * Reads a map's override rows and copies them onto a new map. Shared by the user's maps and the presets, so
 * the two can never disagree on which columns make up an override.
 *
 * @internal
 */
trait CopiesMapEntries
{
    private function copyEntries(ShortcutMap $from, ShortcutMap $to): void
    {
        $rows = $from->entries
            ->map(fn (ShortcutMapEntry $entry): array => [
                'target' => $entry->target,
                'letter' => $entry->letter,
                'disabled' => $entry->disabled,
                'payload' => $entry->payload,
            ])
            ->all();

        if ($rows !== []) {
            $to->entries()->createMany($rows);
        }
    }

    /** @return array<string, array<string, mixed>> target identity => only the fields the override sets */
    private function overridesOf(ShortcutMap $map): array
    {
        $entries = [];

        foreach ($map->entries as $entry) {
            $data = [];

            if ($entry->letter !== null) {
                $data['letter'] = $entry->letter;
            }
            if ($entry->disabled) {
                $data['disabled'] = true;
            }
            if ($entry->payload !== null) {
                $data['payload'] = $entry->payload;
            }

            if ($data !== []) {
                $entries[$entry->target] = $data;
            }
        }

        return $entries;
    }
}
