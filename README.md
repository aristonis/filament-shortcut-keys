# Filament shortcut keys

![Filament Shortcut Keys](https://raw.githubusercontent.com/aristonis/filament-shortcut-keys/main/art/cover.jpg)

[![Latest Version on Packagist](https://img.shields.io/packagist/v/aristonis/filament-shortcut-keys.svg?style=flat-square)](https://packagist.org/packages/aristonis/filament-shortcut-keys)
[![Total Downloads](https://img.shields.io/packagist/dt/aristonis/filament-shortcut-keys.svg?style=flat-square)](https://packagist.org/packages/aristonis/filament-shortcut-keys)
[![PHP Version](https://img.shields.io/packagist/php-v/aristonis/filament-shortcut-keys.svg?style=flat-square)](https://packagist.org/packages/aristonis/filament-shortcut-keys)
[![Filament](https://img.shields.io/badge/filament-4.x%20%7C%205.x-FDAE4B?style=flat-square)](https://filamentphp.com)
[![Laravel](https://img.shields.io/badge/laravel-12%20%7C%2013-FF2D20?style=flat-square)](https://laravel.com)
[![License](https://img.shields.io/github/license/aristonis/filament-shortcut-keys.svg?style=flat-square)](https://github.com/aristonis/filament-shortcut-keys/blob/main/LICENSE.md)

[![tests](https://img.shields.io/github/actions/workflow/status/aristonis/filament-shortcut-keys/tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/aristonis/filament-shortcut-keys/actions/workflows/tests.yml?query=branch%3Amain)
[![database](https://img.shields.io/github/actions/workflow/status/aristonis/filament-shortcut-keys/tests-database.yml?branch=main&label=database&style=flat-square)](https://github.com/aristonis/filament-shortcut-keys/actions/workflows/tests-database.yml?query=branch%3Amain)
[![js tests](https://img.shields.io/github/actions/workflow/status/aristonis/filament-shortcut-keys/tests-js.yml?branch=main&label=js%20tests&style=flat-square)](https://github.com/aristonis/filament-shortcut-keys/actions/workflows/tests-js.yml?query=branch%3Amain)
[![phpstan](https://img.shields.io/github/actions/workflow/status/aristonis/filament-shortcut-keys/phpstan.yml?branch=main&label=phpstan&style=flat-square)](https://github.com/aristonis/filament-shortcut-keys/actions/workflows/phpstan.yml?query=branch%3Amain)
[![code style](https://img.shields.io/github/actions/workflow/status/aristonis/filament-shortcut-keys/fix-code-style.yml?branch=main&label=code%20style&style=flat-square)](https://github.com/aristonis/filament-shortcut-keys/actions/workflows/fix-code-style.yml?query=branch%3Amain)
[![Docs](https://img.shields.io/badge/docs-aristonis.org-blue?style=flat-square)](https://aristonis.org/open-source/filament-shortcut-keys/docs)

Keyboard shortcuts for a Filament panel, assigned automatically. The plugin walks the panel's
registered resources, pages, and actions, gives each one a letter, and injects the resulting keymap
into every page. There is no per-resource wiring: add a resource and it gets a shortcut.

Admins can remap or disable their own keys, and a developer you trust can edit the shared map that
everyone else starts from.

> Status: **1.0.** Filament 4 or 5 on Laravel 12 and 13, PHP 8.2 or newer.

## Install

```bash
composer require aristonis/filament-shortcut-keys
php artisan vendor:publish --tag="filament-shortcut-keys-migrations"
php artisan migrate
```

The migrations store admins' own keys and shared presets. If you set keys only in the config file
(`'customization' => 'config'`), nothing is stored and you can skip them.

Register the plugin on your panel:

```php
use Aristonis\FilamentShortcutKeys\FilamentShortcutKeysPlugin;

public function panel(Panel $panel): Panel
{
    return $panel->plugin(FilamentShortcutKeysPlugin::make());
}
```

Then publish the client script:

```bash
php artisan filament:assets
```

Run it once after registering the plugin, even on an app set up with `filament:install`: its
`filament:upgrade` hook ran during `composer require`, before the plugin was on a panel, so it
published nothing for it. After that, the hook republishes the script on every `composer install` or
`update`; without the hook, run `php artisan filament:assets` after every update. See the **[Getting started guide](https://aristonis.org/open-source/filament-shortcut-keys/docs)**.

## Documentation — two audiences

- **For developers → [documentation site](https://aristonis.org/open-source/filament-shortcut-keys/docs)** — human
  guides: getting started, the shortcuts, row actions, customization, custom bindings, configuration,
  pruning, translations, security, troubleshooting and limitations.
- **For AI agents → [Laravel Boost](https://laravel.com/docs/boost)** — the package ships Boost guidelines and
  skills in [`resources/boost/`](https://github.com/aristonis/filament-shortcut-keys/tree/main/resources/boost). Pick the package when the interactive
  `php artisan boost:install` asks for third-party packages, or add it to `boost.json` under `packages`
  and run `boost:install` again; your coding agent then loads the guideline and the
  `filament-shortcut-keys-*` skills.

## What it does

- **Shortcuts with no wiring.** Every registered resource and page gets a `G`-then-letter navigation
  key, header actions get bare letters, and every table gets the same fixed keys: `/` search, `J`/`K`
  row cursor, `Space` select, `Enter` edit, `Delete` delete, arrows to move and page, `Shift`+`A` select
  all, `Shift`+`F` filters.
- **Keys that stay out of the browser's way.** No default key needs `Alt`, `Ctrl` or `Cmd`, keys match the
  physical key on any layout, and nothing fires while you type or while a modal, menu or select has the keyboard.
- **Safe defaults.** A header action is keyed only when a stray press is harmless (it opens a page, a
  modal or a confirmation); hidden and disabled actions get no key.
- **Row actions you name** (`->rowActions(['approve', 'reject'])`) get one stable letter across the panel,
  including relation manager and table widget tables.
- **Real controls, real permissions.** A shortcut clicks the Filament control or follows the route you
  would have used, so authorization and confirmations stay Filament's.
- **Customization.** `personal` mode lets each admin remap, disable and add their own bindings; `locked`
  gives everyone one shared map. A trusted admin, behind a gate you supply, edits the shared presets.
  `config` mode takes keys from the config file alone and needs no database.
- **Discoverability and accessibility.** A `?` cheatsheet, a reference page, key badges with
  `aria-keyshortcuts`, and a switch that turns single-key shortcuts off per browser.
- **Maintenance.** `shortcut-keys:prune` removes stored overrides whose target no longer exists.

## Testing

```bash
composer test   # PHP suite on SQLite; FSK_DB_DRIVER=pgsql|mysql runs it on a real driver
npm test        # browser client, on node alone
```

## Changelog

Please see [CHANGELOG](https://github.com/aristonis/filament-shortcut-keys/blob/main/CHANGELOG.md) for more information on what has changed recently.

## Contributing

Please see [CONTRIBUTING](https://github.com/aristonis/filament-shortcut-keys/blob/main/.github/CONTRIBUTING.md) for details.

## Security Vulnerabilities

Please review [our security policy](https://github.com/aristonis/filament-shortcut-keys/blob/main/.github/SECURITY.md) on how to report security vulnerabilities.

## Credits

- [Mekad Alibrahem](https://github.com/aristonis)
- [All Contributors](https://github.com/aristonis/filament-shortcut-keys/graphs/contributors)

## License

The MIT License (MIT). Please see [License File](https://github.com/aristonis/filament-shortcut-keys/blob/main/LICENSE.md) for more information.
