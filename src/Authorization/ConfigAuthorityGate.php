<?php

namespace Aristonis\FilamentShortcutKeys\Authorization;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Config-backed authoring gate reading `shortcut-keys.authorize`. Supported forms:
 *
 *   - null / absent → deny (the safe default).
 *   - Closure(?Authenticatable $user, string $panelId): bool → its boolean result.
 *   - any other type → deny, with a warning in the log unless it is false.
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

        // false reads as "nobody", which is what it does, so only a value that looks like a grant is reported.
        if ($rule !== null && $rule !== false) {
            $this->warnOnce($rule);
        }

        return false;
    }

    /** The gate is asked several times while one page renders. */
    private function warnOnce(mixed $rule): void
    {
        $type = get_debug_type($rule);

        once(fn () => Log::warning("Shortcut keys: the authorize option holds a value of type [{$type}], so nobody may edit the shared presets. Set it to null, a closure or the name of a Gate ability."));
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
