<?php

namespace Aristonis\FilamentShortcutKeys\Core\ValueObjects;

final readonly class NavItem
{
    /** @param  string|null  $letterHint  the text the letter is picked from; null picks it from the label */
    public function __construct(
        public string $structureKey,
        public string $label,
        public string $url,
        public ?string $letterHint = null,
    ) {}
}
