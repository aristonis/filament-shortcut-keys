@php
    use Filament\Support\Icons\Heroicon;
@endphp

{{--
    Filament's compiled theme ships its own component classes but not Tailwind's utilities, so what the
    modal's own components do not cover is styled here, on Filament's colour and size tokens, and needs
    no custom theme.
--}}
<style>
    .fsk-groups { display: flex; flex-direction: column; gap: calc(var(--spacing) * 5); }
    .fsk-group[hidden], .fsk-row[hidden] { display: none; }
    .fsk-set { margin-bottom: calc(var(--spacing) * 1); font-size: var(--text-xs); line-height: 1rem; font-weight: 600; color: var(--gray-500); }
    .fsk-set:where(.dark, .dark *) { color: var(--gray-400); }
    .fsk-row {
        display: flex; align-items: center; justify-content: space-between; gap: calc(var(--spacing) * 4);
        padding-block: calc(var(--spacing) * 1.5); font-size: var(--text-sm); line-height: 1.25rem; color: var(--gray-700);
    }
    .fsk-row:where(.dark, .dark *) { color: var(--gray-300); }
    .fsk-keys { flex-shrink: 0; white-space: nowrap; }
    .fsk-keys kbd {
        display: inline-block; padding: .125rem .375rem;
        border: 1px solid var(--gray-300); border-radius: var(--radius-md); background: var(--gray-50);
        color: var(--gray-700); font-family: var(--font-mono); font-size: var(--text-xs); line-height: 1rem;
    }
    .fsk-keys kbd:where(.dark, .dark *) { border-color: rgb(255 255 255 / .2); background: rgb(255 255 255 / .05); color: var(--gray-200); }
    .fsk-keys > * + * { margin-inline-start: calc(var(--spacing) * 1); }
    .fsk-then { font-size: var(--text-xs); color: var(--gray-500); }
    .fsk-then:where(.dark, .dark *) { color: var(--gray-400); }
    .fsk-note { font-size: var(--text-sm); line-height: 1.25rem; color: var(--gray-500); }
    .fsk-note:where(.dark, .dark *) { color: var(--gray-400); }
    .fsk-no-matches:not(:empty) { margin-top: calc(var(--spacing) * 4); }
    .fsk-foot { display: flex; flex-direction: column; align-items: flex-start; gap: calc(var(--spacing) * 4); }
    .fsk-switch { display: flex; align-items: flex-start; gap: calc(var(--spacing) * 3); font-size: var(--text-sm); line-height: 1.25rem; color: var(--gray-950); }
    .fsk-switch:where(.dark, .dark *) { color: #fff; }
    .fsk-switch-help { display: block; }
    .fsk-switch input { flex-shrink: 0; margin-top: calc(var(--spacing) * .5); }
</style>

<x-filament::modal
    id="filament-shortcut-keys-cheatsheet"
    :heading="trans('filament-shortcut-keys::shortcut-keys.overlay.title')"
    :aria-label="trans('filament-shortcut-keys::shortcut-keys.overlay.title')"
    width="2xl"
    :autofocus="true"
    :close-button="true"
    :close-by-clicking-away="true"
    :close-by-escaping="true"
>
    @if ($groups === [])
        <p class="fsk-note">{{ trans('filament-shortcut-keys::shortcut-keys.empty') }}</p>
    @else
        <div>
            <x-filament::input.wrapper
                inline-prefix
                :prefix-icon="Heroicon::MagnifyingGlass"
                prefix-icon-alias="tables::search-field"
            >
                <x-filament::input
                    type="search"
                    inline-prefix
                    autocomplete="off"
                    autofocus
                    data-fsk-filter
                    :aria-label="trans('filament-shortcut-keys::shortcut-keys.overlay.filter_label')"
                    :placeholder="trans('filament-shortcut-keys::shortcut-keys.overlay.filter_placeholder')"
                />
            </x-filament::input.wrapper>

            <p
                role="status"
                class="fsk-note fsk-no-matches"
                data-fsk-no-matches="{{ trans('filament-shortcut-keys::shortcut-keys.overlay.no_matches') }}"
            ></p>
        </div>

        <div class="fsk-groups">
            @foreach ($groups as $group)
                <div class="fsk-group">
                    <p class="fsk-set">{{ trans('filament-shortcut-keys::shortcut-keys.sets.' . $group['set']) }}</p>
                    @foreach ($group['rows'] as $row)
                        <div class="fsk-row" @if ($row['presence'] ?? null) data-fsk-presence="{{ $row['presence'] }}" @endif>
                            <span data-fsk-label>{{ $row['label'] }}</span>
                            {{-- A held combination reads left to right in every language. A sequence has a translated
                                word between its keys, so it follows the page. --}}
                            <span class="fsk-keys" @unless ($row['sequence']) dir="ltr" @endunless>
                                @foreach ($row['keys'] as $key)
                                    @if ($row['sequence'] && ! $loop->first)
                                        <span class="fsk-then">{{ trans('filament-shortcut-keys::shortcut-keys.overlay.then') }}</span>
                                    @endif
                                    <kbd>{{ $key }}</kbd>
                                @endforeach
                            </span>
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    @endif

    <x-slot name="footer">
        <div class="fsk-foot">
            <label class="fsk-switch">
                <x-filament::input.checkbox data-fsk-single-keys checked />
                <span>
                    {{ trans('filament-shortcut-keys::shortcut-keys.overlay.single_keys') }}
                    <span class="fsk-note fsk-switch-help">{{ trans('filament-shortcut-keys::shortcut-keys.overlay.single_keys_help') }}</span>
                </span>
            </label>

            <x-filament::link :href="$referenceUrl">
                {{ trans('filament-shortcut-keys::shortcut-keys.overlay.full_reference') }}
            </x-filament::link>
        </div>
    </x-slot>
</x-filament::modal>
