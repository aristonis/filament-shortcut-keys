<?php

namespace Aristonis\FilamentShortcutKeys\Authorization;

use Illuminate\Contracts\Auth\Authenticatable;

/**
 * The developer's authoring gate: may this user edit a panel's SYSTEM shortcut maps? This is an
 * authoring capability check, not per-shortcut permission filtering — the resolved keymap itself is
 * public. Default posture is deny; access must be granted explicitly via configuration.
 *
 * When `shortcut-keys.authorize` is a string ability name, `$panelId` is forwarded to Laravel's Gate as
 * the ability's argument. A policy that Laravel matches to it never answers in place of a defined
 * ability; one registered for the panel id answers only when the ability is not defined.
 * `$panelId` must be a registered panel id, never raw request input.
 */
interface AuthorityGate
{
    public function allowsAuthoring(?Authenticatable $user, string $panelId): bool;
}
