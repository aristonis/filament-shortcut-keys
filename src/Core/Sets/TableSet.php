<?php

namespace Aristonis\FilamentShortcutKeys\Core\Sets;

use Aristonis\FilamentShortcutKeys\Core\Contracts\NavigationProvider;
use Aristonis\FilamentShortcutKeys\Core\Contracts\PageContextProvider;
use Aristonis\FilamentShortcutKeys\Core\Contracts\ReservesKeys;
use Aristonis\FilamentShortcutKeys\Core\Contracts\ShortcutSet;
use Aristonis\FilamentShortcutKeys\Core\ValueObjects\KeyCombo;
use Aristonis\FilamentShortcutKeys\Core\ValueObjects\ModifierScheme;
use Aristonis\FilamentShortcutKeys\Core\ValueObjects\ShortcutBinding;
use Aristonis\FilamentShortcutKeys\Core\ValueObjects\ShortcutTarget;

/** Table shortcuts: a fixed key per behaviour (search, row/page movement, row actions), active only when the page has a table. */
final class TableSet implements ReservesKeys, ShortcutSet
{
    /**
     * Built-in row actions this set binds to fixed keys (edit=Enter, delete=Delete). The custom
     * RowActionSet excludes these names so a dev can't auto-letter a key that's already reserved.
     */
    public const RESERVED_RECORD_ACTIONS = ['edit', 'delete'];

    /** Every behavior this set binds, and the physical key it binds it to in a left-to-right panel. */
    private const CODES = [
        'search' => 'Slash',
        'row-up' => 'ArrowUp',
        'row-down' => 'ArrowDown',
        'select' => 'Space',
        'edit' => 'Enter',
        'delete' => 'Delete',
        'page-prev' => 'ArrowLeft',
        'page-next' => 'ArrowRight',
        'cursor-down' => 'KeyJ',
        'cursor-up' => 'KeyK',
        'cursor-release' => 'Escape',
    ];

    /**
     * Keys pressed with Shift on top of the set's modifiers. That keeps A and F free for header and row
     * actions, which take their letters from the unshifted pool.
     */
    private const SHIFTED_CODES = [
        'select-all' => 'KeyA',
        'filters' => 'KeyF',
    ];

    /**
     * @param  bool  $rightToLeft  mirrors the pagination arrows, matching a right-to-left panel where
     *                             Filament already flips the previous/next buttons and their icons.
     * @param  ModifierScheme|null  $modifier  a developer-configured scheme; null keeps the convention
     */
    public function __construct(private bool $rightToLeft = false, private ?ModifierScheme $modifier = null) {}

    /** @return KeyCombo[] every key this set binds, so a set sharing its pool can route around them */
    public function reservedKeys(): array
    {
        return array_values($this->combos());
    }

    /** @return string[] the behaviors this set always binds, whatever the panel direction */
    public static function behaviors(): array
    {
        return [...array_keys(self::CODES), ...array_keys(self::SHIFTED_CODES)];
    }

    /** The modifiers one behavior is pressed with. */
    public function modifierFor(string $behavior): ModifierScheme
    {
        return isset(self::SHIFTED_CODES[$behavior])
            ? $this->defaultModifier()->withShift()
            : $this->defaultModifier();
    }

    public function key(): string
    {
        return 'table';
    }

    public function defaultModifier(): ModifierScheme
    {
        return $this->modifier ?? ModifierScheme::none();
    }

    public function discover(NavigationProvider $navigationProvider, PageContextProvider $pageContextProvider, string $panelId): array
    {
        if (! $pageContextProvider->hasTable()) {
            return [];
        }

        $bindings = [];
        foreach ($this->combos() as $behavior => $combo) {
            $bindings[] = new ShortcutBinding(new ShortcutTarget('table', $behavior), $combo);
        }

        return $bindings;
    }

    /** @return array<string, KeyCombo> behavior => key */
    private function combos(): array
    {
        $codes = self::CODES;

        if ($this->rightToLeft) {
            [$codes['page-prev'], $codes['page-next']] = [$codes['page-next'], $codes['page-prev']];
        }

        $combos = [];
        foreach ([...$codes, ...self::SHIFTED_CODES] as $behavior => $code) {
            $combos[$behavior] = new KeyCombo($this->modifierFor($behavior), $code);
        }

        return $combos;
    }

    public function clientHandler(): string
    {
        return 'table';
    }
}
