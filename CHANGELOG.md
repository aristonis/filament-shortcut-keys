# Changelog

All notable changes to `filament-shortcut-keys` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project
adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.3.0] - 2026-12-25

### Added

- The `?` cheatsheet has a filter box. Type to keep only the shortcuts whose label contains the text,
  ignoring case, accents and Arabic hamza and vowel marks. The first `Esc` clears the text, the second
  closes the cheatsheet.
- `Shift`+`A` selects every row on the page of a table, and clears them on a second press.
- `Shift`+`F` opens the filters of a table, in every filter layout. When they are always visible it moves the
  focus to the first one.
- Arabic translations. A panel running in `ar` shows the cheatsheet, the **Keyboard shortcuts** page and
  the **Manage shortcuts** page in Arabic. Key names such as `Ctrl` stay as they are. If you published
  your own `ar` file, it still wins, and a key it lacks now falls back to Arabic instead of English.
- `FilamentShortcutKeysPlugin::make()->registerNavigation(false)` takes the **Keyboard shortcuts** page out
  of a panel's sidebar. The page still opens by its URL and from the `?` cheatsheet. Like any page hidden
  from the sidebar it has no letter unless `navigation.include_hidden` is on, so another page can take
  `K`; pin one under `overlay` to keep it.

### Changed

- The table keys now include `A` and `F` pressed with `Shift` on top of the table's own modifiers. Nothing
  changes with the default modifiers. If you put another set on `['shift']`, or on the table's modifiers
  plus `shift`, `A` and `F` are reserved there: an automatic letter moves to another one, and a letter you
  pinned or an admin saved on them is ignored. See [Upgrading](https://aristonis.org/open-source/filament-shortcut-keys/docs).
- In a language whose script has no `a` to `z`, the plugin's own two pages take their letter from their
  English name, so they keep `K` and `M` when those are free. Before, a translated name in such a script
  took the first free letter and could move the letter of another page. If you had translated those two
  names yourself, the automatic letters of other pages can change once; to keep one, set its `letter`
  under `overlay` in the config.
- The cheatsheet opens in Filament's own modal, so it follows the panel's colours, font and dark mode.
  Its element id is now `filament-shortcut-keys-cheatsheet`; custom CSS that targets
  `filament-shortcut-keys-overlay` needs the new id. Run `php artisan filament:assets` after updating,
  unless Composer already runs `filament:upgrade`: the old script does not open the new cheatsheet.
- The page behind the open cheatsheet is `inert`: the mouse and a screen reader's browse mode no longer
  reach it.
- Saving a change from code with `EditUserMap` or `AuthorSystemMap` throws `InvalidMapEditException` when
  the letter is not one of `a` to `z`, or the target is not written as `set:name`. Before, the change was
  stored and did nothing. `EditUserMap::enable()` still takes any target, so you can remove such a change.
- `ShortcutKeysException` is now an interface. Catching it works as before; only a class of your own that
  extends it has to implement it instead.

### Deprecated

- A cheatsheet view published in 1.2 or earlier
  (`resources/views/vendor/filament-shortcut-keys/overlay.blade.php`). It keeps working, without the
  panel's theme and the filter box, and support for it may be removed in a later release. To move,
  delete the file and run `php artisan view:clear`; see
  [Upgrading](https://aristonis.org/open-source/filament-shortcut-keys/docs) in the docs.

### Fixed

- A page loads the active shortcut map once. Before, it loaded the same map twice, or three times when the
  keymap was not cached yet, with up to nine queries where three are enough.
- A navigation shortcut or a custom binding no longer gets the same key as a table key that you moved to
  that letter, when the two use the same modifiers. The table key keeps the letter, and the other shortcut
  gets another one. The default modifiers were not affected.
- A map that does not exist in the panel is reported with `ShortcutMapNotFoundException`, so catching
  `ShortcutKeysException` covers it too. It is still a `ModelNotFoundException`.
- An `authorize` value of a type the plugin cannot use, such as `true`, writes a warning to the log. It
  still denies everyone, but before, nothing said why.
- When `authorize` names a gate ability, a policy that Laravel matches to the panel ID can no longer answer
  in its place. Before, a method of that policy named like the ability decided who could edit the shared
  presets, even when the ability said no. If you registered a policy for the panel ID with `Gate::policy()`
  and did not define the ability, that policy still decides.
- The **Manage shortcuts** page refuses a letter that would not work, and says why: a character outside `a`
  to `z`, a reserved key, or a letter already given to another shortcut, which it names. Before, it saved
  the change, and the shortcut kept its old letter or one of the two lost its key.
- A set configured to `['shift']` alone no longer fires while you type a capital letter, and the single-key
  shortcuts switch now covers it.
- The cheatsheet lists `Enter` and `Delete` only when a row on the page has an edit or delete action.
  Before, a view-only table listed both, and pressing them did nothing.
- In a right-to-left panel, a key combination in the cheatsheet and on the **Keyboard shortcuts** page
  now reads `Alt` `Shift` `D`. Before, the keys were shown in reverse. A cheatsheet or page view you
  published keeps the old order until you publish it again.
- When the **Manage shortcuts** page refuses a change, the message is translated and says what to do.
  Before, it was always in English and written for developers.
- On older Filament releases, the buttons at the top of the **Manage shortcuts** page no longer run off
  the screen. They wrap onto a new line, as they do in current Filament releases.
- The first group in the cheatsheet no longer has extra space above it when the group before it is
  hidden.

## [1.2.2] - 2026-12-24

### Fixed

- A header action that posts to its url (`->postToUrl()`) now submits its form from the shortcut, with
  the CSRF token, exactly as a click does. Before, the shortcut opened the url as a normal page. Since
  the post runs at once, the action gets no automatic letter on bare keys; pin one in `overlay` to give
  it a key. Actions that post to the same url get no key, since one could submit another's form.
- A header action url now loads from its shortcut the way a click loads it. In a panel without
  `->spa()`, or for a url in `spaUrlExceptions()`, that is a full page load. Before, the shortcut always
  swapped the page into the panel, and a page outside the panel rendered broken.

## [1.2.1] - 2026-11-24

### Fixed

- A header action whose url opens in a new tab (`->url($url, shouldOpenInNewTab: true)` or
  `->openUrlInNewTab()`) now opens in a new tab from its shortcut too. Before, the shortcut loaded the
  url into the current tab, and a page outside the panel, such as a print view, rendered broken.
  ([#11](https://github.com/aristonis/filament-shortcut-keys/issues/11))

## [1.2.0] - 2026-11-22

### Added

- Filament 4 support. The same release runs on Filament 4.x (Livewire 3) and 5.x (Livewire 4); nothing
  changes in the panel or in config.

## [1.1.0] - 2026-11-22

### Changed

**Navigation letters follow the sidebar.** Letters are assigned in sidebar order: ungrouped items, then
groups in the order the panel registers them, sorted inside each group, then cluster pages. Some
automatic letters move on upgrade; pinned letters do not.

**Hidden pages get no key by default.** Resources and pages with `shouldRegisterNavigation()` false no
longer get a navigation shortcut. Set `'navigation' => ['include_hidden' => true]` in
`config/shortcut-keys.php` to restore them (lettered after every sidebar item), or pin one in the
overlay to give that page a key.

### Fixed

- A nested resource, a resource without an `index` page, or a page whose route needs a parameter no
  longer makes every panel page return a 500.
- The navigation list is no longer reused across requests in long-running workers such as Octane.
- The installation docs now say to run `php artisan filament:assets` after registering the plugin, even
  with the `filament:upgrade` hook.

## [1.0.0] - 2026-11-21

First release. Keyboard shortcuts for a Filament panel, derived from what the panel already declares.

### Added

**Shortcuts without configuration.** Navigation shortcuts are built from every registered resource
and page, header actions from each page's own action list, and table keys from one fixed set that
applies to a page's own table, its relation managers and its header, footer or dashboard table
widgets. Adding a resource gives it a shortcut; nothing to register.

**Keys that stay out of the browser's way.** Nothing is held down by default. Navigation and custom
bindings use a leader key, `G` then a letter; header and row actions use bare letters. `Alt` and
`Ctrl` combinations belong to the browser, the OS and the keyboard layout (`Alt`+`D`, the `Alt`+`Shift`
layout switch, `Option` typing on a Mac), and a page cannot tell which are free. `G` waits about a
second and a half for its letter and `Esc` cancels it.

**A header action is keyed only when a stray press is harmless.** On bare letters, an action gets a
default key if it opens a page, a modal or a confirmation; one that does its work on the click gets
none unless a developer pins it. A hidden or disabled header action gets no key and takes no letter.
A header action is never lettered automatically onto a registered row action's letter, on any page,
so header letters do not change with the tables a page has.

**Table keys.** `/` searches, `J` and `K` start and move a row cursor, `Esc` releases it, `Space`
selects, `Enter` edits and `Delete` deletes the marked row through Filament's own confirm. While the
cursor is live the arrows move it and page the table; otherwise they scroll the page as usual. The
cursor holds real focus and follows the record, so a sort, a search or a refresh never points a row
key at a different record. On a page with several tables, `J` and `K` walk all their rows in page
order, and `/` and paging act on the table the cursor is in.

**Keys go where the user's attention is.** No bare or `G` shortcut fires while typing in a field, while a modal,
an open select, a dropdown, a menu or a tab list has the keyboard, or with `Enter`/`Space` on a focused
button. A held key fires an action once; moving the row cursor (`J`, `K`, `↑`, `↓`) repeats while
held, like scrolling. Keys typed through an input method are ignored. After a shortcut clicks a
control that sends a Livewire request, bare keys and `G` sequences are ignored until the response
arrives, for at most about two seconds, so a quick second key cannot land behind a modal that is about
to open.

**Real controls, real permissions.** A shortcut clicks the Filament control or follows the route you
would have used yourself, so authorization and confirmation modals stay Filament's. The plugin never
invents a privileged action and never calls a Livewire method directly.

**Stable identity.** A shortcut is keyed on the resource class or the action name, never on a slug or
a label, so a stored override survives both renaming and reordering.

**Three modes.** `locked` gives every admin one shared map. `personal` lets each admin customize their
own: the first edit forks the shared map, stores only the differences, and leaves everything else
following the conventions, so a resource added later still appears in a customized map. `config`
takes keys only from the config file and stores nothing, so the migrations are optional.

**Custom bindings.** An admin can bind a key to a route in the app or to an element already on the
page. Those two shapes are the whole surface, which is what keeps a binding from becoming a way to
reach something you could not otherwise reach.

**Gated authoring of shared maps.** An authority gate you supply, denying by default, can let a
trusted admin create a preset, clone one, edit a shared map in place, or make a preset the panel
default that every admin without their own map uses (everyone, in `locked` mode). Editing in place and
changing the default ask for explicit confirmation, because both change keys for other admins.

**Discoverability.** A reference page lists what is the same everywhere in the panel (navigation,
custom bindings, the table keys and the row-action letters), `?` opens a cheatsheet of what is active
on the current page, and a small key badge sits on each navigation link, header action and custom
binding target that has a key.

**Accessibility.** A badged control carries `aria-keyshortcuts`, so a screen reader announces its
key; a `G` sequence gets none, since the attribute cannot express one. The cheatsheet has a switch
that turns every single-key shortcut off in that browser, for people using assistive technology or
voice control; held-modifier shortcuts, if configured, keep working.

**Row actions.** Register your own row-action names once and each gets a stable letter across the
whole panel, active on any table exposing an action of that name, dispatched against the marked row.
Relation manager and widget tables load after the page, so there the cheatsheet lists a row action
only while a row carrying it is on the page, labelled from its name.

**Configuration.** Per-set keys (`['g']` for a leader, `[]` for bare keys, or held modifiers), a config
overlay that pins a letter or drops a shortcut with no database rows, the authority gate, and the
cache lifetime. Changing any of them reaches the cached keymap on the next request.

**Maintenance.** `shortcut-keys:prune` removes stored overrides whose target no longer exists. It only
deletes what it can prove is gone, and reports the rest rather than guessing.

**Portability.** Any authenticatable model, keyed by integer, UUID, or ULID. Tested against SQLite,
MySQL 8 and PostgreSQL 16 on every push, and on Laravel 12 and 13.

**Agent guidelines.** Guidelines and skills for Laravel Boost. Pick the package in the interactive
`boost:install`; a non-interactive install skips third-party packages, so add it to `boost.json` under
`packages` and run `boost:install` again.

### Requirements

- PHP 8.2 or newer
- Laravel 12 or 13
- Filament 5.x; Filament 4 is not supported
- MySQL 5.7+, MariaDB 10.2+, PostgreSQL, or SQLite (the schema uses a native `json` column); CI
  tests SQLite, MySQL 8 and PostgreSQL 16, not older versions or MariaDB
- Published assets; without them no key fires. An app set up with `filament:install` republishes them
  on every `composer install` or `update` through `filament:upgrade`; otherwise run
  `php artisan filament:assets` after install and after each update

### Known limitations

- **English only.** Every string is translatable and publishing the language files gets you a fully
  translated panel, but only English ships.
- **Right to left is unproven.** Pagination keys are mirrored for an RTL panel and that mirroring is
  tested, but the experience as a whole has not been verified in a browser.
- **A page cannot declare its own shortcuts.** Shortcuts come from navigation, page actions, and
  tables.
- **Keys are chosen per deployment, not per admin.** Configured once for everyone; each admin can only
  switch single-key shortcuts off for themselves.
- **Admins customize navigation only.** The manage page does not offer table or row-action keys; a
  developer can still move them with the config overlay.
- **Automatic letters follow sidebar order.** Adding a screen can move a later letter; pin the ones
  people rely on in the config overlay.
- **An action whose only modal is a form schema counts as instant** and gets no default bare key,
  because that cannot be known without mounting it. Give it a modal heading or pin it.
- **`G` sequences carry no `aria-keyshortcuts`.** The attribute cannot express a sequence; the
  cheatsheet lists them.
- **The keymap is public.** It is built from every registered page without a permission check, so it
  reveals which pages exist, not what an admin may do. Access is enforced when the key fires. A page
  whose existence is itself sensitive does not belong in a panel's navigation.
- **Header and row actions cannot share navigation's keys.** The two groups are lettered by
  separate resolvers, so a configuration that puts them on the same scheme is refused rather than
  allowed to hand one key to two shortcuts.
- **One fixed leader per set is the only sequence.** No user-defined sequences, and no command
  palette.
- **Table keys need a table the page can see.** A page's own table, relation managers, and header,
  footer or dashboard table widgets are detected. A table placed through a page's own `content()`
  schema or `Livewire::make()`, or a widget placed through `getWidgetsSchemaComponents()`, is not, so
  that page gets no table keys unless it is a table page itself.
- **Navigation follows registration, not the sidebar.** A page hidden from the sidebar with
  `$shouldRegisterNavigation = false` still gets a key; disable it in the config overlay if it should
  not. Items added with `$panel->navigationItems()` get none.
- **A pool holds at most 26 letters.** Past that, a shortcut gets no key. The default bare pool has 23,
  since `G`, `J` and `K` are taken.
- **Custom bindings are managed from code, not the page.** The manage page can add or replace one but
  not remove or disable it.

[Unreleased]: https://github.com/aristonis/filament-shortcut-keys/compare/v1.3.0...HEAD
[1.3.0]: https://github.com/aristonis/filament-shortcut-keys/compare/v1.2.2...v1.3.0
[1.2.2]: https://github.com/aristonis/filament-shortcut-keys/compare/v1.2.1...v1.2.2
[1.2.1]: https://github.com/aristonis/filament-shortcut-keys/compare/v1.2.0...v1.2.1
[1.2.0]: https://github.com/aristonis/filament-shortcut-keys/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/aristonis/filament-shortcut-keys/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/aristonis/filament-shortcut-keys/releases/tag/v1.0.0
