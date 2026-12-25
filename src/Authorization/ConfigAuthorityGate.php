<?php

namespace Aristonis\FilamentShortcutKeys\Authorization;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Config-backed authoring gate reading `shortcut-keys.authorize`. Supported forms:
 *
 *   - null / absent → deny (the safe default).
 *   - Closure(?Authenticatable $user, string $panelId): bool → its boolean result.
 *   - string (a Gate ability name) → the ability, checked for the given user; denied when unauthenticated.
 */
final readonly class ConfigAuthorityGate implements AuthorityGate
{
    private const CONFIG_KEY = 'shortcut-keys.authorize';

    public function allowsAuthoring(?Authenticatable $user, string $panelId): bool
    {
        $rule = config(self::CONFIG_KEY);

        if ($rule instanceof Closure) {
            // Strict true only: a truthy non-bool (e.g. 1, 'yes') must not silently grant authoring.
            return $rule($user, $panelId) === true;
        }

        if (is_string($rule)) {
            // A named Gate ability is always user-scoped: no user means no authority.
            return $user !== null && Gate::forUser($user)->allows($rule, $this->gateArguments($rule, $panelId));
        }

        return false;
    }

    /**
     * A policy that happens to match the panel id could decide who may author. Laravel looks for one
     * only under argument key 0, so another key leaves the decision to the ability.
     *
     * @return array<int, string>
     */
    private function gateArguments(string $ability, string $panelId): array
    {
        // Registering a policy for the panel id without defining the ability is a deliberate choice.
        $policyIsChosen = ! Gate::has($ability) && isset(Gate::policies()[$panelId]);

        return $policyIsChosen || ! $this->policyWouldAnswer($ability, $panelId) ? [$panelId] : [1 => $panelId];
    }

    private function policyWouldAnswer(string $ability, string $panelId): bool
    {
        $policy = Gate::getPolicyFor($panelId);
        $method = str_contains($ability, '-') ? Str::camel($ability) : $ability;

        return $policy !== null && is_callable([$policy, $method]);
    }
}
