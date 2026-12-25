<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Customization mode
    |--------------------------------------------------------------------------
    |
    | Whether end users may personalize their own shortcut maps.
    |
    |   'personal' — each user may fork and remap their own shortcuts.
    |   'locked'   — no personalization. Admins use the panel's default system
    |                map (set on the manage page), or the conventions if none is
    |                set; a selection made earlier in 'personal' mode is kept.
    |   'config'   — keys come only from the conventions and this file. Nothing
    |                is stored: the migrations are optional and the manage page
    |                is not registered.
    |
    | Any other value throws.
    |
    */

    'customization' => 'personal',

    /*
    |--------------------------------------------------------------------------
    | Per-set modifiers
    |--------------------------------------------------------------------------
    |
    | How each shortcut set's letters are pressed. Values are tokens:
    |
    |   ['g']                  — a leader key: press g, release, then the letter.
    |                            Any single letter works; it cannot be mixed
    |                            with modifier tokens.
    |   []                     — bare keys, e.g. table search on "/".
    |   'ctrl', 'alt', 'shift', 'meta' — held modifiers, e.g. ['alt', 'shift'].
    |
    | The defaults avoid held modifiers on purpose: the browser, the OS and
    | keyboard layouts already own many of them (Alt+D, Alt+F, the Alt+Shift
    | layout switch, Option typing characters on a Mac), and a page cannot tell
    | which. Remove a set from this list to put it back on its built-in scheme;
    | an unknown token throws.
    |
    | Two sets sharing a scheme share one letter pool, so they can never be
    | assigned the same key. A leader key is reserved among bare keys. The table
    | also takes A and F with Shift added to its own scheme.
    | Header and row actions may not share navigation's or custom's scheme
    | (they are lettered separately); that throws, naming the set.
    |
    */

    'modifiers' => [
        'navigation' => ['g'],
        'global' => [],
        'table' => [],
        'row-action' => [],
        'custom' => ['g'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Authoring authorization
    |--------------------------------------------------------------------------
    |
    | Controls who may edit a panel's SYSTEM shortcut maps. Default is deny.
    |
    |   null                     — deny everyone.
    |   Closure(?Authenticatable $user, string $panelId): bool
    |                            — custom predicate; return true to allow.
    |   string                   — a Gate ability name, checked as
    |                              Gate::forUser($user)->allows($ability, $panelId).
    |
    | Any other type denies everyone and, unless it is false, logs a warning.
    |
    */

    'authorize' => null,

    /*
    |--------------------------------------------------------------------------
    | Developer overlay
    |--------------------------------------------------------------------------
    |
    | Force or disable specific shortcuts at the code level, keyed by target
    | identity (e.g. 'navigation:App\Filament\Resources\ProductResource', or
    | 'global:export' for a header action). Each entry is one of:
    |
    |   ['letter' => 'r']     — force this shortcut onto the letter R.
    |   ['disabled' => true]  — remove this shortcut from the keymap.
    |
    */

    'overlay' => [],

    /*
    |--------------------------------------------------------------------------
    | Navigation
    |--------------------------------------------------------------------------
    |
    | Resources and pages hidden from the sidebar ($shouldRegisterNavigation =
    | false) get no navigation shortcut by default: many only open with a
    | record or a parameter, so a key to their bare URL would land on an error.
    |
    |   'include_hidden' => true — letter them too, after every sidebar item.
    |                              A hidden page whose URL needs a parameter
    |                              is still skipped.
    |
    | A letter pinned in the overlay above also gives one hidden target a key.
    | A value other than true or false throws.
    |
    */

    'navigation' => [
        'include_hidden' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache
    |--------------------------------------------------------------------------
    |
    | Time-to-live, in seconds, for the cached panel-wide (navigation) keymap.
    |
    | Freshness does not depend on this. The cache key is a fingerprint of the panel id, the
    | navigation, the active map's identity and version, the developer config (overlay, modifiers and
    | the keys they reserve), the locale and the package's cache format, so changing any of them
    | already produces a different key. It does not include the user: admins on the same map share
    | one entry. What the fingerprint cannot do is remove the entry it moved away from, and
    | nothing else in this package deletes it either: every edit and every deploy that touches
    | navigation leaves its predecessor behind. The lifetime is what reclaims those, which matters
    | most on a store that never expires anything on its own.
    |
    | null caches forever. Only choose it on a store you actively manage, and expect the keyspace to
    | grow with the number of edits your admins make.
    |
    */

    'cache' => [
        'ttl' => 86400,
    ],

];
