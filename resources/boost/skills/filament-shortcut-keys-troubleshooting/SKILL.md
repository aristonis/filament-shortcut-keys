---
name: filament-shortcut-keys-troubleshooting
description: Diagnose why a keyboard shortcut from aristonis/filament-shortcut-keys does not fire, fires the wrong thing, or shows a stale key — covering the typing guard, table focus, unrendered controls, set precedence, letter assignment and the keymap cache. Use when a shortcut misbehaves in a panel and the cause is not obvious.
---

# Skill — why a shortcut is not working

Work top down. Most reports end at the first three, and most of those are the design working.

## 0. No key at all works, anywhere

Almost always a missing `php artisan filament:assets`. The keymap is rendered server-side, so it is in
the page either way and everything looks installed — but the script that reads it was never published.

```bash
curl -I https://your-panel.test/js/filament-shortcut-keys/filament-shortcut-keys.js
```

A 404 confirms it. Run `php artisan filament:assets` and reload. An app whose `composer.json` runs
`@php artisan filament:upgrade` in `post-autoload-dump` republishes it on every Composer install or
update; add that hook if it is missing. On a local path install, re-run it after rebuilding the
package's script.

If the file is a 200 and still nothing fires, the map may be absent from the page entirely — check for
`filament-shortcut-keys-map` in the source before going further.

If only bare keys and `G` sequences are dead, the user may have switched single-key shortcuts off in
the cheatsheet. The choice is stored in that browser's local storage under
`filament-shortcut-keys:single-keys`.

If every key works except `Shift` + `/` after an update, the published script is older than the package:
run `php artisan filament:assets`. If the cheatsheet opens but has no filter box and ignores the panel's
theme, the app has an old published copy at
`resources/views/vendor/filament-shortcut-keys/overlay.blade.php`. That copy is deprecated: delete it and
run `php artisan view:clear`.

## 1. Is the key in the keymap at all?

The server injects the map into every panel page as a JSON block with id
`filament-shortcut-keys-map`. Read it in the browser console:

```js
JSON.parse(document.getElementById('filament-shortcut-keys-map').textContent)
```

Each group carries its set, its client handler, its held modifiers, its leader key (null for none)
and its bindings. If the binding is absent, the problem is server-side discovery — skip to section 4.
If it is present, the problem is dispatch.

## 2. Nothing fires while typing

By design. Bare keys, `g` sequences and keys with only `Shift` are ignored while an input, textarea,
select or contenteditable element has focus; shortcuts on `Ctrl`, `Alt` or `Cmd`, if configured, still
fire there. Bare-key sets additionally require their own context: table keys only act when the page has
a table.

If a bare key seems dead, check whether focus is sitting in the table's search box — that is the usual
cause, and pressing a key there types rather than acts.

A `G` shortcut is two presses: `G`, then the letter within about a second and a half. A `G` typed
into a field stays a `G`, and a press of `Alt`+`G` belongs to the browser. Bare keys also stay quiet while a
modal, an open select, a dropdown or a menu has the keyboard.

After a shortcut clicks a control that sends a Livewire request, bare keys and `G` sequences are
ignored until the response arrives, for at most about two seconds. A key pressed in that window is
dropped, not queued.

## 3. The key fires but nothing happens

The shortcut clicks a real control or follows a real route. When nothing happens, usually nothing was
there to click:

- **The control is not rendered.** Filament does not render a control the viewer cannot trigger, so an
  unauthorized action's key is a no-op. Intended, not a bug.
- **The route is refused.** A custom binding pointing at a page the admin cannot open navigates there
  and gets a 403. Also intended.
- **The table does not expose that action.** `Enter` needs an edit action on the row, `Delete` a delete
  action, `/` a searchable column. Without them the key has no target, and the cheatsheet leaves `Enter` and
  `Delete` out.
- **No row is focused.** Row actions dispatch against the focused row. Start the cursor with `J` or `K`
  first.
- **The arrow keys scroll the page instead of moving rows.** By design: they move the cursor only while
  it is live. Press `J` or `K` to start it, and again after clicking elsewhere or pressing `Esc`.

A useful check: does clicking the control with the mouse work for this user? If not, the shortcut is
behaving correctly.

## 4. The binding is missing from the keymap

- **A row action you expected** — only registered names are bound, and only on pages whose table
  exposes that name. See `filament-shortcut-keys-row-actions`.
- **A page you expected** — navigation is built from registered resources and pages. If it is not
  registered on the panel, it has no shortcut.
- **A shortcut you disabled in the overlay** — a disabled entry is removed before letters are assigned.
- **A header action that runs on the click itself** — it gets no default key, so a stray keystroke
  cannot run it. Give it a confirmation or a modal, or pin a letter for it in the `overlay` config.
  An action whose only modal is a form schema counts as instant, because that is not knowable without
  mounting it.
- **A shortcut with a forced letter that collided** — a forced letter that is not a–z or sits on a
  reserved key (`g`, `j`, `k`, a table key) is ignored, and the shortcut keeps its automatic letter. A
  forced letter on a key an automatic shortcut holds takes it, and that shortcut moves to another
  letter. Only two forced letters on one key drop a shortcut: the later one. Row-action letters count
  as forced, so pinning a row action onto a sibling's letter drops whichever is later in
  `->rowActions([...])`.
- **A table on a page that is not a table page** — table keys and row actions reach the page's own
  table, relation managers, and header, footer or dashboard table widgets. A table placed through the
  page's `content()` schema or `Livewire::make()`, or a widget placed through
  `getWidgetsSchemaComponents()`, is not detected.

## 5. The wrong thing fires

When one key could match more than one active set, the client resolves in a fixed order:

```
custom > table > global > navigation
```

Sets on different modifiers cannot collide at all, so this only arises within a shared modifier pool.
Two sets configured onto the same scheme share one letter pool, which prevents duplicates but does move
letters around — if keys shifted after a config change, that is why.

## 6. The keymap is stale

The cache key is a fingerprint of the panel id, the navigation, the active map's identity and
version, the overlay, the `modifiers` config, the reserved keys, the locale and a cache format
version. It does not include the user. Any of those changing produces a different key, so a stale map
almost always means a version that did not move:

- **Wrote to the tables directly?** Every content change must bump the map's `version`. The application
  services do this; raw SQL does not.
- **Changed navigation?** The nav version token is derived from the registered resources and pages, so
  adding or renaming one busts the key by itself.
- **Changed config?** The overlay, the `modifiers` schemes and the reserved keys are hashed into the
  key. Editing the config file is enough — but a cached config in production still needs
  `config:clear`.

## 7. Right-to-left panels

Pagination arrows are mirrored server-side, so the key that fires matches the direction shown. If they
feel backwards, check the panel's direction rather than the plugin: it reads Filament's own
`filament-panels::layout.direction`.

Row-movement arrows are **not** mirrored — up is up in any direction.

A combination such as `Alt` `Shift` `D` is always written left to right. A `g` sequence follows the
panel, so in Arabic `g` is on the right. If combinations show in reverse, the app has its own published
copy of the view under `resources/views/vendor/filament-shortcut-keys`; it needs publishing again.

## 8. The key works but shows no badge

Only shortcuts that map to one stable element get a badge: navigation links, header actions and
custom bindings. Badges for `G` shortcuts appear only while `G` waits for its letter. Table keys and
row actions never do, because a table key has no single element and a
row action repeats per row. Both are listed in the `Shift` + `/` cheatsheet instead.

If a shortcut that should carry one does not, the element the badge attaches to was not found, and
where to look depends on how the shortcut fires.

A shortcut that fires by clicking uses one selector for both jobs, so a missing badge means a dead
key as well: go to section 3.

A shortcut that fires by navigating is different. The handler only calls `Livewire.navigate(url)` and
never queries the page, while the badge looks for an `a[href]` matching that url exactly. So the key
can work perfectly and still show no badge, which means the href Filament rendered is not
character-for-character the url in the keymap. Compare the two in the browser: read the url from the
`filament-shortcut-keys-map` script block and the `href` from the link itself.

## What is not supported

Before investigating further, these never worked and are not bugs:

- user-defined sequences or macros; the only sequence is a set's leader key (`g` then a letter)
- a command palette or fuzzy search
- header actions inside an `ActionGroup` dropdown
- a page declaring its own shortcuts
- per-admin modifier schemes — modifiers are configured per deployment
