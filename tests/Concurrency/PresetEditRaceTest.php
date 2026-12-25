<?php

use Aristonis\FilamentShortcutKeys\Core\Enums\MapType;
use Aristonis\FilamentShortcutKeys\Core\ValueObjects\MapEntryEdit;
use Aristonis\FilamentShortcutKeys\Models\ShortcutMap;
use Aristonis\FilamentShortcutKeys\Persistence\EloquentSystemMapAuthor;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/** Makes a blocked query fail after a moment, so a wait shows up as an error the test can see. */
function failFastOnLocks(ConnectionInterface $connection): void
{
    $connection->statement($connection->getDriverName() === 'pgsql'
        ? "set lock_timeout = '500ms'"
        : 'set innodb_lock_wait_timeout = 1');
}

/** Whether the query gave up waiting for a lock: 55P03 on PostgreSQL, 1205 on MySQL. */
function gaveUpOnLock(?QueryException $exception): bool
{
    [$state, $code] = $exception?->errorInfo ?? [null, null];

    return $state === '55P03' || $code === 1205;
}

function saveAsOtherAdmin(ConnectionInterface $connection, int $presetId, MapEntryEdit $edit): void
{
    $default = DB::getDefaultConnection();
    DB::setDefaultConnection($connection->getName());

    try {
        (new EloquentSystemMapAuthor)->saveEntry('admin', $presetId, $edit);
    } finally {
        DB::setDefaultConnection($default);
    }
}

it('makes a second admin wait while a preset is being saved, and loses neither edit', function (string $otherTarget, array $expected) {
    $preset = ShortcutMap::query()->create([
        'panel_id' => 'admin',
        'type' => MapType::SYSTEM,
        'default_marker' => 'admin',
        'version' => 1,
    ]);
    $second = $this->second();
    failFastOnLocks($second);
    $otherEdit = new MapEntryEdit($otherTarget, 'x', false);

    // The other admin saves right after the first save has read the preset and before it writes.
    $raced = false;
    $blocked = null;
    DB::listen(function ($query) use (&$raced, &$blocked, $second, $preset, $otherEdit) {
        if ($raced || ! str_contains($query->sql, 'shortcut_maps') || ! str_starts_with(strtolower($query->sql), 'select')) {
            return;
        }

        $raced = true;

        try {
            saveAsOtherAdmin($second, $preset->id, $otherEdit);
        } catch (QueryException $exception) {
            $blocked = $exception;
        }
    });

    (new EloquentSystemMapAuthor)->saveEntry('admin', $preset->id, new MapEntryEdit('navigation:orders', 'o', false));

    expect($raced)->toBeTrue('the race never triggered, so this asserted nothing')
        ->and(gaveUpOnLock($blocked))->toBeTrue('the second save did not wait for the first');

    saveAsOtherAdmin($second, $preset->id, $otherEdit);

    $preset->refresh()->load('entries');

    expect($preset->entries->pluck('letter', 'target')->sortKeys()->all())->toBe($expected)
        ->and($preset->version)->toBe(3);
})->with([
    'the same shortcut' => ['navigation:orders', ['navigation:orders' => 'x']],
    'two shortcuts' => ['navigation:users', ['navigation:orders' => 'o', 'navigation:users' => 'x']],
]);
