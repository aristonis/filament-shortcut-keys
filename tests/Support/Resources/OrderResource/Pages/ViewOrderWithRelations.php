<?php

namespace Aristonis\FilamentShortcutKeys\Tests\Support\Resources\OrderResource\Pages;

use Aristonis\FilamentShortcutKeys\Tests\Support\Resources\OrderResource;
use Filament\Resources\Pages\ViewRecord;

/** Lets a test choose how the relation managers are declared: a class, a configuration or a group. */
final class ViewOrderWithRelations extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    /** @var array<mixed> */
    public static array $relations = [];

    public function getAllRelationManagers(): array
    {
        return self::$relations;
    }
}
