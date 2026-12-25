<?php

namespace Aristonis\FilamentShortcutKeys\Core\Resolution;

use Aristonis\FilamentShortcutKeys\Core\Contracts\AcceptsCustomBindings;
use Aristonis\FilamentShortcutKeys\Core\Contracts\MapRepository;
use Aristonis\FilamentShortcutKeys\Core\Contracts\NavigationProvider;
use Aristonis\FilamentShortcutKeys\Core\Contracts\PageContextProvider;
use Aristonis\FilamentShortcutKeys\Core\Contracts\Resolver;
use Aristonis\FilamentShortcutKeys\Core\Enums\BindingSource;
use Aristonis\FilamentShortcutKeys\Core\Sets\ShortcutSetRegistry;
use Aristonis\FilamentShortcutKeys\Core\ValueObjects\KeyCombo;
use Aristonis\FilamentShortcutKeys\Core\ValueObjects\ModifierScheme;
use Aristonis\FilamentShortcutKeys\Core\ValueObjects\ShortcutBinding;
use Aristonis\FilamentShortcutKeys\Core\ValueObjects\ShortcutTarget;
use Aristonis\FilamentShortcutKeys\Exceptions\UnknownShortcutSetException;

final readonly class ShortcutResolver implements Resolver
{
    /**
     * @param  array<string, string[]>  $reservedCodes  keys no letter may take, by pool (see KeyReservations)
     * @param  array<string, string[]>  $claimedCodes  keys a shortcut holds on other pages, by pool: an
     *                                                 automatic letter steps around them so it does not
     *                                                 move from page to page, but a forced one may take them
     */
    public function __construct(
        private ShortcutSetRegistry $registry,
        private array $overlay = [],
        private ?MapRepository $maps = null,
        private array $reservedCodes = [],
        private array $claimedCodes = [],
    ) {}

    public function resolve(NavigationProvider $nav, PageContextProvider $page, string $panelId, string $authType = '', string $authId = ''): ResolvedMap
    {
        $entries = $this->maps?->activeMap($authType, $authId, $panelId)->entries ?? [];

        $bindings = $this->registry->discover($nav, $page, $panelId);
        $bindings = $this->applyOverlay($bindings);
        $bindings = $this->applyActiveMap($bindings, $entries);
        $bindings = $this->addCustomBindings($bindings, $entries);
        $bindings = $this->keepEnabled($bindings);
        $bindings = $this->assignLetters($bindings);

        return $this->group($bindings);
    }

    /**
     * Applies developer config overrides. A forced letter is set as a fixed combo now, before
     * letter assignment, so LetterAssigner keeps it and routes other keys around it. A disable is
     * only flagged here; keepEnabled() removes it before assignment. An invalid forced letter is
     * ignored, so one bad config value can't take down the whole map.
     */
    private function applyOverlay(array $bindings): array
    {
        $bindingsOverlaid = [];
        foreach ($bindings as $binding) {
            $rule = $this->overlay[$binding->target->identity()] ?? null;

            if ($rule === null) {
                $bindingsOverlaid[] = $binding;

                continue;
            }

            if ($rule['disabled'] ?? false) {
                $bindingsOverlaid[] = $this->disabled($binding, BindingSource::OVERLAY);

                continue;
            }

            // A pinned letter is a developer asking for the key, so it also turns on a shortcut the
            // set left off by default.
            $bindingsOverlaid[] = isset($rule['letter'])
                ? $this->forced($binding, (string) $rule['letter'], BindingSource::OVERLAY, enable: true)
                : $binding;
        }

        return $bindingsOverlaid;
    }

    /**
     * Applies the user's active map over the convention bindings. A remap re-letters the shortcut
     * within its set's own modifier scheme; a disable is flagged (removed later by keepEnabled).
     * Targets the map does not mention fall through to convention unchanged.
     */
    private function applyActiveMap(array $bindings, array $entries): array
    {
        $bindingsMapped = [];
        foreach ($bindings as $binding) {
            $entry = $entries[$binding->target->identity()] ?? null;

            if ($entry === null) {
                $bindingsMapped[] = $binding;

                continue;
            }

            if ($entry['disabled'] ?? false) {
                $bindingsMapped[] = $this->disabled($binding, BindingSource::USER);

                continue;
            }

            $bindingsMapped[] = isset($entry['letter'])
                ? $this->forced($binding, (string) $entry['letter'], BindingSource::USER)
                : $binding;
        }

        return $bindingsMapped;
    }

    /**
     * Adds the user's custom bindings: active-map entries that carry a payload whose set accepts them.
     * They point at a target with no convention shortcut, so each one adds a key.
     * The accepting set lives in only one of the two registries, so the split never double-adds one.
     */
    private function addCustomBindings(array $bindings, array $entries): array
    {
        $present = [];
        foreach ($bindings as $binding) {
            $present[$binding->target->identity()] = true;
        }

        foreach ($entries as $identity => $entry) {
            if (isset($present[$identity]) || ! isset($entry['payload'])) {
                continue;
            }

            [$set, $structureKey] = array_pad(explode(':', (string) $identity, 2), 2, '');
            if (! $this->registry->get($set) instanceof AcceptsCustomBindings) {
                continue; // only a custom-binding set accepts a payload entry
            }

            $letter = $entry['letter'] ?? null;
            $combo = is_string($letter) ? $this->forcedCombo($this->schemeFor($set), $letter) : null;

            $bindings[] = new ShortcutBinding(
                new ShortcutTarget($set, $structureKey),
                $combo,
                true,
                BindingSource::USER,
                $structureKey,
                $entry['payload'],
            );
        }

        return $bindings;
    }

    private function keepEnabled(array $bindings): array
    {
        return array_values(array_filter($bindings, fn ($binding) => $binding->enabled));
    }

    private function assignLetters(array $bindings): array
    {
        // Pool by effective modifier scheme: only bindings that share a scheme can collide.
        $pools = [];
        foreach ($bindings as $binding) {
            $pools[$this->schemeOf($binding)->toString()][] = $binding;
        }

        $assigner = new LetterAssigner;
        $result = [];
        foreach ($pools as $name => $pool) {
            $result = array_merge(
                $result,
                $assigner->assign($this->schemeOf($pool[0]), $pool, [...$this->reservedCodes[$name] ?? [], ...$this->claimedCodes[$name] ?? []]),
            );
        }

        return $result;
    }

    private function group(array $bindings): ResolvedMap
    {
        // A set can press some of its keys with an extra modifier, and a group has one modifier for all.
        $groups = [];
        foreach ($bindings as $binding) {
            $groups[$binding->target->set . ' ' . $this->schemeOf($binding)->toString()][] = $binding;
        }

        $resolvedGroups = [];
        foreach ($groups as $group) {
            $resolvedGroups[] = new ResolvedGroup($group[0]->target->set, $this->schemeOf($group[0]), $group);
        }

        return new ResolvedMap($resolvedGroups);
    }

    private function disabled(ShortcutBinding $binding, BindingSource $source): ShortcutBinding
    {
        return new ShortcutBinding($binding->target, $binding->keyCombo, false, $source, $binding->letterHint, $binding->payload);
    }

    /** Forces a shortcut onto a specific letter, or returns it unchanged if the letter is unusable. */
    private function forced(ShortcutBinding $binding, string $letter, BindingSource $source, bool $enable = false): ShortcutBinding
    {
        $combo = $this->forcedCombo($this->schemeOf($binding), $letter);
        if ($combo === null) {
            return $binding;
        }

        return new ShortcutBinding($binding->target, $combo, $enable || $binding->enabled, $source, $binding->letterHint, $binding->payload);
    }

    /** A letter forced onto a set's scheme, or null if it isn't a–z or its key is reserved in that pool. */
    private function forcedCombo(ModifierScheme $scheme, string $letter): ?KeyCombo
    {
        if (! preg_match('/^[a-z]$/i', $letter)) {
            return null;
        }

        $code = 'Key' . strtoupper($letter);

        if (in_array($code, $this->reservedCodes[$scheme->toString()] ?? [], true)) {
            return null;
        }

        return new KeyCombo($scheme, $code);
    }

    /** The modifiers a binding is pressed with: its own once it has a key, its set's until then. */
    private function schemeOf(ShortcutBinding $binding): ModifierScheme
    {
        return $binding->keyCombo->modifiers ?? $this->schemeFor($binding->target->set);
    }

    private function schemeFor(string $set): ModifierScheme
    {
        $shortcutSet = $this->registry->get($set);
        if ($shortcutSet === null) {
            throw UnknownShortcutSetException::forSet($set);
        }

        return $shortcutSet->defaultModifier();
    }
}
