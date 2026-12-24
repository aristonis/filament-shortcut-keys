<?php

namespace Aristonis\FilamentShortcutKeys\Tests\Support\Resources\OrderResource\Pages;

use Aristonis\FilamentShortcutKeys\Tests\Support\Resources\OrderResource;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\Pages\ViewRecord;

final class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    /**
     * `archive` wants the A that the registered `approve` row action holds. `print` and `share` open
     * their url in a new tab, set the two ways Filament allows. `invoice` opens a page outside the
     * panel in the same tab, and `resend` posts to a url whose quotes and ampersand need escaping, after
     * a disabled action that posts to the same one.
     *
     * `remind`, `invoiceAgain` and `dispute` post from the other three shapes a header action can take.
     * `accept` and `decline` post to one url and differ only in the button's value, and `hold` shares
     * its url with an action inside a group.
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('archive')->requiresConfirmation(),
            Action::make('print')->url('/print/order', shouldOpenInNewTab: true),
            Action::make('share')->url('/share/order')->openUrlInNewTab(),
            Action::make('invoice')->url('/invoice/order'),
            Action::make('resendLater')->url('/resend/order?copy=1&note="late"')->postToUrl()->disabled()->tooltip('Sent today'),
            Action::make('resend')->url('/resend/order?copy=1&note="late"')->postToUrl(),
            Action::make('remind')->url('/remind/order')->postToUrl()->link(),
            Action::make('invoiceAgain')->url('/invoice/again')->postToUrl()->iconButton()->icon('heroicon-m-arrow-path'),
            Action::make('dispute')->url('/dispute/order')->postToUrl()->badge(),
            Action::make('accept')->url('/decide/order')->postToUrl()->extraAttributes(['name' => 'decision', 'value' => 'accept']),
            Action::make('decline')->url('/decide/order')->postToUrl()->extraAttributes(['name' => 'decision', 'value' => 'decline']),
            Action::make('hold')->url('/hold/order')->postToUrl(),
            ActionGroup::make([
                Action::make('holdAndNotify')->url('/hold/order')->postToUrl()->extraAttributes(['name' => 'notify', 'value' => '1']),
            ]),
        ];
    }
}
