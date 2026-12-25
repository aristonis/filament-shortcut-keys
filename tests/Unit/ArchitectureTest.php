<?php

use Aristonis\FilamentShortcutKeys\Application\AuthorSystemMap;
use Aristonis\FilamentShortcutKeys\Core\Contracts\SystemMapAuthor;
use Aristonis\FilamentShortcutKeys\Filament\Pages\ManageShortcuts;
use Aristonis\FilamentShortcutKeys\FilamentShortcutKeysServiceProvider;
use Aristonis\FilamentShortcutKeys\Persistence\ConfigOnlyAuthor;
use Aristonis\FilamentShortcutKeys\Persistence\EloquentSystemMapAuthor;

// The port saves presets without asking who is saving: AuthorSystemMap holds the permission check and
// the confirmation. The page is listed because it builds that service and reads a preset's letters.
arch('no other class uses the port that writes shared presets')
    ->expect(SystemMapAuthor::class)
    ->toOnlyBeUsedIn([
        AuthorSystemMap::class,
        ManageShortcuts::class,
        FilamentShortcutKeysServiceProvider::class,
        ConfigOnlyAuthor::class,
        EloquentSystemMapAuthor::class,
    ]);

arch('the store behind shared presets is reached through its port')
    ->expect([EloquentSystemMapAuthor::class, ConfigOnlyAuthor::class])
    ->toOnlyBeUsedIn(FilamentShortcutKeysServiceProvider::class);
