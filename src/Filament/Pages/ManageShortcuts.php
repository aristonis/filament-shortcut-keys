<?php

namespace Aristonis\FilamentShortcutKeys\Filament\Pages;

use Aristonis\FilamentShortcutKeys\Application\AuthorSystemMap;
use Aristonis\FilamentShortcutKeys\Application\EditUserMap;
use Aristonis\FilamentShortcutKeys\Application\SelectActiveMap;
use Aristonis\FilamentShortcutKeys\Authorization\AuthorityGate;
use Aristonis\FilamentShortcutKeys\Core\Contracts\ListMaps;
use Aristonis\FilamentShortcutKeys\Core\Contracts\MapEditor;
use Aristonis\FilamentShortcutKeys\Core\Contracts\MapRepository;
use Aristonis\FilamentShortcutKeys\Core\Contracts\MapSelector;
use Aristonis\FilamentShortcutKeys\Core\Contracts\NavigationProvider;
use Aristonis\FilamentShortcutKeys\Core\Contracts\PresetReader;
use Aristonis\FilamentShortcutKeys\Core\Contracts\SystemMapAuthor;
use Aristonis\FilamentShortcutKeys\Core\Enums\CustomizationMode;
use Aristonis\FilamentShortcutKeys\Core\Enums\MapType;
use Aristonis\FilamentShortcutKeys\Core\Resolution\LetterClash;
use Aristonis\FilamentShortcutKeys\Core\ValueObjects\MapEntryEdit;
use Aristonis\FilamentShortcutKeys\Core\ValueObjects\MapSummary;
use Aristonis\FilamentShortcutKeys\Exceptions\AuthoringDeniedException;
use Aristonis\FilamentShortcutKeys\Exceptions\EditingLockedException;
use Aristonis\FilamentShortcutKeys\Exceptions\InvalidCustomBindingException;
use Aristonis\FilamentShortcutKeys\Exceptions\ShortcutKeysException;
use Aristonis\FilamentShortcutKeys\FilamentShortcutKeysPlugin;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;

/**
 * The shortcut map manager. Personal-mode admins pick an active map and customize their own keys;
 * an admin the authority gate trusts can also author the shared system presets. Each section is
 * shown only when the current mode or gate permits it, and every write runs through the same
 * application use-cases the rest of the plugin uses.
 */
final class ManageShortcuts extends Page
{
    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?int $navigationSort = 101;

    protected string $view = 'filament-shortcut-keys::pages.manage-shortcuts';

    private const LETTER_PATTERN = '/^[a-z]$/i';

    /** @var MapSummary[]|null per-render cache; the view and every action option list read the same list */
    private ?array $mapSummaries = null;

    public static function getNavigationLabel(): string
    {
        return trans('filament-shortcut-keys::shortcut-keys.manage.nav_label');
    }

    public function getTitle(): string
    {
        return trans('filament-shortcut-keys::shortcut-keys.manage.title');
    }

    /** Hide the page entirely unless the visitor can actually do something here. */
    public static function canAccess(): bool
    {
        // Nothing is stored in 'config' mode, so there is nothing here for anyone to manage.
        if (! CustomizationMode::current()->storesMaps()) {
            return false;
        }

        if (self::modeIsPersonal()) {
            return true;
        }

        return app(AuthorityGate::class)->allowsAuthoring(Filament::auth()->user(), Filament::getCurrentPanel()->getId());
    }

    /**
     * @return array{maps: array<int, array{label: string, isActive: bool, isDefault: bool}>, isPersonal: bool, canAuthor: bool}
     */
    protected function getViewData(): array
    {
        $labels = $this->mapOptions();
        $maps = [];

        foreach ($this->mapSummaries() as $map) {
            $maps[] = [
                'label' => $labels[$map->id],
                'isActive' => $map->isActive,
                'isDefault' => $map->isDefault,
            ];
        }

        return [
            'maps' => $maps,
            'isPersonal' => self::modeIsPersonal(),
            'canAuthor' => $this->canAuthor(),
        ];
    }

    protected function getHeaderActions(): array
    {
        $actions = [];

        if (self::modeIsPersonal()) {
            $actions = [
                $this->changeActiveMapAction(),
                $this->remapAction(),
                $this->disableAction(),
                $this->resetAction(),
                $this->addCustomBindingAction(),
            ];
        }

        if ($this->canAuthor()) {
            $actions = [...$actions, $this->createPresetAction(), $this->clonePresetAction(), $this->editPresetAction(), $this->setDefaultPresetAction()];
        }

        return $actions;
    }

    private function changeActiveMapAction(): Action
    {
        return Action::make('changeActiveMap')
            ->label(trans('filament-shortcut-keys::shortcut-keys.manage.change_active'))
            ->schema([
                Select::make('map')->label(self::fieldLabel('map'))
                    ->options($this->mapOptions())->required(),
            ])
            ->action(fn (array $data) => $this->run(function () use ($data): void {
                [$type, $id] = $this->owner();
                (new SelectActiveMap(app(MapSelector::class), $this->mode()))
                    ->select($type, $id, $this->panelId(), (int) $data['map']);
            }));
    }

    private function remapAction(): Action
    {
        return Action::make('remap')
            ->label(trans('filament-shortcut-keys::shortcut-keys.manage.remap'))
            ->schema([
                Select::make('target')->label(self::fieldLabel('target'))->options($this->targetOptions())->required(),
                $this->letterField(fn (Get $get): ?string => $get('target'), fn (): array => $this->ownEntries()),
            ])
            ->action(fn (array $data) => $this->run(function () use ($data): void {
                [$type, $id] = $this->owner();
                $this->editor()->remap($type, $id, $this->panelId(), $data['target'], strtolower(trim($data['letter'])));
            }));
    }

    private function disableAction(): Action
    {
        return Action::make('disable')
            ->label(trans('filament-shortcut-keys::shortcut-keys.manage.disable'))
            ->schema([Select::make('target')->label(self::fieldLabel('target'))->options($this->targetOptions())->required()])
            ->action(fn (array $data) => $this->run(function () use ($data): void {
                [$type, $id] = $this->owner();
                $this->editor()->disable($type, $id, $this->panelId(), $data['target']);
            }));
    }

    private function resetAction(): Action
    {
        return Action::make('reset')
            ->label(trans('filament-shortcut-keys::shortcut-keys.manage.reset'))
            ->schema([Select::make('target')->label(self::fieldLabel('target'))->options($this->targetOptions())->required()])
            ->action(fn (array $data) => $this->run(function () use ($data): void {
                [$type, $id] = $this->owner();
                $this->editor()->enable($type, $id, $this->panelId(), $data['target']);
            }));
    }

    private function addCustomBindingAction(): Action
    {
        return Action::make('addCustomBinding')
            ->label(trans('filament-shortcut-keys::shortcut-keys.manage.add_custom'))
            ->schema([
                TextInput::make('name')->label(self::fieldLabel('name'))->required()->maxLength(64),
                $this->letterField(
                    fn (Get $get): ?string => filled($get('name')) ? self::customTarget($get('name')) : null,
                    fn (): array => $this->ownEntries(),
                ),
                Select::make('kind')->label(self::fieldLabel('kind'))
                    ->options((array) trans('filament-shortcut-keys::shortcut-keys.manage.kinds'))
                    ->default('route')->required(),
                TextInput::make('value')->label(self::fieldLabel('value'))->required(),
            ])
            ->action(fn (array $data) => $this->run(function () use ($data): void {
                [$type, $id] = $this->owner();
                $this->editor()->addCustomBinding(
                    $type,
                    $id,
                    $this->panelId(),
                    self::customTarget($data['name']),
                    strtolower(trim($data['letter'])),
                    [$data['kind'] => trim($data['value'])],
                );
            }));
    }

    private function createPresetAction(): Action
    {
        return Action::make('createPreset')
            ->label(trans('filament-shortcut-keys::shortcut-keys.manage.create_preset'))
            ->action(fn () => $this->run(fn () => $this->author()->createPreset($this->user(), $this->panelId())));
    }

    private function clonePresetAction(): Action
    {
        return Action::make('clonePreset')
            ->label(trans('filament-shortcut-keys::shortcut-keys.manage.clone_preset'))
            ->schema([Select::make('source')->label(self::fieldLabel('source'))->options($this->presetOptions())->required()])
            ->action(fn (array $data) => $this->run(
                fn () => $this->author()->clonePreset($this->user(), $this->panelId(), (int) $data['source']),
            ));
    }

    private function editPresetAction(): Action
    {
        return Action::make('editPreset')
            ->label(trans('filament-shortcut-keys::shortcut-keys.manage.edit_preset'))
            ->schema([
                Select::make('map')->label(self::fieldLabel('map'))->options($this->presetOptions())->required(),
                Select::make('target')->label(self::fieldLabel('target'))->options($this->targetOptions())->required(),
                $this->letterField(
                    fn (Get $get): ?string => $get('target'),
                    fn (Get $get): ?array => $this->presetEntries((int) $get('map')),
                ),
                Checkbox::make('confirmed')->label(trans('filament-shortcut-keys::shortcut-keys.manage.edit_preset_confirm'))->accepted()->required(),
            ])
            ->action(fn (array $data) => $this->run(function () use ($data): void {
                $this->author()->editInPlace(
                    $this->user(),
                    $this->panelId(),
                    (int) $data['map'],
                    new MapEntryEdit($data['target'], strtolower(trim($data['letter'])), false),
                    (bool) $data['confirmed'],
                );
            }));
    }

    private function setDefaultPresetAction(): Action
    {
        return Action::make('setDefaultPreset')
            ->label(trans('filament-shortcut-keys::shortcut-keys.manage.set_default'))
            ->schema([
                Select::make('map')->label(self::fieldLabel('map'))->options($this->presetOptions())->required(),
                Checkbox::make('confirmed')->label(trans('filament-shortcut-keys::shortcut-keys.manage.set_default_confirm'))->accepted()->required(),
            ])
            ->action(fn (array $data) => $this->run(fn () => $this->author()->makeDefault(
                $this->user(),
                $this->panelId(),
                (int) $data['map'],
                (bool) $data['confirmed'],
            )));
    }

    /**
     * A letter that is refused before it is saved when it would not work, or would take the key another
     * shortcut was given.
     *
     * @param  Closure(Get): ?string  $target  identity of the shortcut the form changes, null until it is chosen
     * @param  Closure(Get): ?array<string, array<string, mixed>>  $entries  overrides of the map the form changes,
     *                                                                       null when the store cannot tell
     */
    private function letterField(Closure $target, Closure $entries): TextInput
    {
        return TextInput::make('letter')->label(self::fieldLabel('letter'))->required()->maxLength(1)
            ->regex(self::LETTER_PATTERN)
            ->validationMessages(['regex' => trans('filament-shortcut-keys::shortcut-keys.manage.letter_invalid')])
            ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $target, $entries): void {
                $identity = $target($get);

                if ($identity === null || preg_match(self::LETTER_PATTERN, (string) $value) !== 1) {
                    return;
                }

                $overrides = $entries($get);
                $clash = $overrides === null
                    ? null
                    : FilamentShortcutKeysPlugin::get()->letterClash($this->panelId(), $overrides, $identity, (string) $value);

                if ($clash !== null) {
                    $fail($this->clashMessage($clash));
                }
            });
    }

    private function clashMessage(LetterClash $clash): string
    {
        if ($clash->holder === null) {
            return trans('filament-shortcut-keys::shortcut-keys.manage.letter_unavailable');
        }

        return trans('filament-shortcut-keys::shortcut-keys.manage.letter_taken', [
            'shortcut' => $this->targetOptions()[$clash->holder->identity()] ?? $clash->holder->structureKey,
        ]);
    }

    /** @return array<string, array<string, mixed>> the overrides of the acting user's active map */
    private function ownEntries(): array
    {
        return app(MapRepository::class)->activeMap(...[...$this->owner(), $this->panelId()])->entries;
    }

    /** @return array<string, array<string, mixed>>|null */
    private function presetEntries(int $mapId): ?array
    {
        $store = app(SystemMapAuthor::class);

        return $store instanceof PresetReader ? $store->presetEntries($this->panelId(), $mapId) : null;
    }

    private static function customTarget(string $name): string
    {
        return 'custom:' . trim($name);
    }

    /** Without an explicit label Filament humanizes the field name, which is always English. */
    private static function fieldLabel(string $field): string
    {
        return trans("filament-shortcut-keys::shortcut-keys.manage.fields.$field");
    }

    private function run(callable $write): void
    {
        try {
            $write();
            // The map list was read while building the actions, before this write; drop it so the
            // page renders what the write changed.
            $this->mapSummaries = null;
            Notification::make()->title(trans('filament-shortcut-keys::shortcut-keys.manage.saved'))->success()->send();
        } catch (ShortcutKeysException $exception) {
            Notification::make()->title($this->refusalMessage($exception))->danger()->send();
        } catch (ModelNotFoundException | QueryException) {
            // A tampered or stale map id, or two selections saved at the same moment, ends up here.
            // The framework's message can hold a query, so the admin sees only the generic text.
            Notification::make()->title(trans('filament-shortcut-keys::shortcut-keys.manage.failed'))->danger()->send();
        }
    }

    /** Exception messages are English and written for developers, so an admin is shown a translated text. */
    private function refusalMessage(ShortcutKeysException $exception): string
    {
        $key = match (true) {
            $exception instanceof InvalidCustomBindingException => 'invalid_destination',
            $exception instanceof AuthoringDeniedException,
            $exception instanceof EditingLockedException => 'not_allowed',
            default => 'failed',
        };

        return trans("filament-shortcut-keys::shortcut-keys.manage.$key");
    }

    private function editor(): EditUserMap
    {
        return new EditUserMap(app(MapEditor::class), $this->mode());
    }

    private function author(): AuthorSystemMap
    {
        return new AuthorSystemMap(app(AuthorityGate::class), app(SystemMapAuthor::class));
    }

    /** @return array<string, string> target identity => label, for the navigation shortcuts a user can remap */
    private function targetOptions(): array
    {
        $overlay = config('shortcut-keys.overlay', []);
        $options = [];
        foreach (app(NavigationProvider::class)->items($this->panelId()) as $item) {
            $identity = 'navigation:' . $item->structureKey;

            // The config has the last word on a shortcut it turns off, so no change here could bring it back.
            if (! ($overlay[$identity]['disabled'] ?? false)) {
                $options[$identity] = $item->label;
            }
        }

        return $options;
    }

    /**
     * Every map's display label, by id. The one place presets are numbered, so the list on the page
     * and every picker call the same preset by the same number.
     *
     * @return array<int, string> map id => display label
     */
    private function mapOptions(): array
    {
        $options = [];
        $preset = 0;

        foreach ($this->mapSummaries() as $map) {
            $options[$map->id] = $this->mapLabel($map, $map->type === MapType::SYSTEM && ! $map->isDefault ? ++$preset : 0);
        }

        return $options;
    }

    /** @return array<int, string> system preset id => label, for cloning and editing */
    private function presetOptions(): array
    {
        $presetIds = array_map(
            fn (MapSummary $map): int => $map->id,
            array_filter($this->mapSummaries(), fn (MapSummary $map): bool => $map->type === MapType::SYSTEM),
        );

        return array_intersect_key($this->mapOptions(), array_flip($presetIds));
    }

    /** @return MapSummary[] */
    private function mapSummaries(): array
    {
        [$type, $id] = $this->owner();

        return $this->mapSummaries ??= app(ListMaps::class)->available($type, $id, $this->panelId());
    }

    private function mapLabel(MapSummary $map, int $preset): string
    {
        if ($map->type === MapType::CUSTOM) {
            return trans('filament-shortcut-keys::shortcut-keys.manage.map_custom');
        }

        if ($map->isDefault) {
            return trans('filament-shortcut-keys::shortcut-keys.manage.map_default');
        }

        return trans('filament-shortcut-keys::shortcut-keys.manage.map_preset', ['number' => $preset]);
    }

    private function canAuthor(): bool
    {
        return app(AuthorityGate::class)->allowsAuthoring($this->user(), $this->panelId());
    }

    private function user(): ?Authenticatable
    {
        return Filament::auth()->user();
    }

    /** @return array{0: string, 1: string} the acting user's morph type and id */
    private function owner(): array
    {
        $user = $this->user();

        return [
            $user instanceof Model ? $user->getMorphClass() : '',
            (string) ($user?->getAuthIdentifier() ?? ''),
        ];
    }

    private function panelId(): string
    {
        return Filament::getCurrentPanel()->getId();
    }

    private function mode(): string
    {
        return config('shortcut-keys.customization', CustomizationMode::PERSONAL->value);
    }

    private static function modeIsPersonal(): bool
    {
        return config('shortcut-keys.customization', CustomizationMode::PERSONAL->value) === CustomizationMode::PERSONAL->value;
    }
}
