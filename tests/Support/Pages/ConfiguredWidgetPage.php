<?php

namespace Aristonis\FilamentShortcutKeys\Tests\Support\Pages;

use Aristonis\FilamentShortcutKeys\Tests\Support\Widgets\PendingOrders;
use Filament\Pages\Page;

/** Places its table widget with properties, which Filament wraps in a WidgetConfiguration. */
final class ConfiguredWidgetPage extends Page
{
    protected function getHeaderWidgets(): array
    {
        return [PendingOrders::make(['columnSpan' => 'full'])];
    }
}
