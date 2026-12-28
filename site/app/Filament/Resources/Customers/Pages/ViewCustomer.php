<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Resources\Customers\CustomerResource;
use App\Models\Customer;
use App\Shop\Loyalty;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use InvalidArgumentException;

class ViewCustomer extends ViewRecord
{
    protected static string $resource = CustomerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('adjustPoints')
                ->label(__('loyalty.adjust'))
                ->icon(Heroicon::OutlinedGift)
                ->visible(fn (): bool => Loyalty::isOn())
                ->authorize(fn (): bool => (bool) auth()->user()?->isOwner())
                ->schema([
                    TextInput::make('points')->label(__('loyalty.adjust_points'))->helperText(__('loyalty.adjust_help'))
                        ->integer()->minValue(-1000000)->maxValue(1000000)->required(),
                    TextInput::make('reason')->label(__('loyalty.reason'))->required()->maxLength(200),
                ])
                ->action(function (Customer $record, array $data): void {
                    try {
                        Loyalty::adjust($record, (int) $data['points'], $data['reason'], auth()->user());
                        Notification::make()->success()->title(__('admin.common.saved'))->send();
                    } catch (InvalidArgumentException) {
                        Notification::make()->danger()->title(__('loyalty.adjust_refused'))->send();
                    }
                }),
            Action::make('redeemPoints')
                ->label(__('loyalty.redeem'))
                ->icon(Heroicon::OutlinedTicket)
                ->visible(fn (): bool => Loyalty::isOn())
                ->authorize(fn (): bool => (bool) auth()->user()?->isOwner())
                ->modalDescription(fn (Customer $record): string => __('loyalty.redeem_help', ['n' => Loyalty::balance($record)]))
                ->schema([
                    Radio::make('reward')->label(__('loyalty.redeem_pick'))->required()
                        ->options(fn (): array => collect(Loyalty::rewards())->mapWithKeys(fn (array $reward): array => [
                            $reward['id'] => __('loyalty.rule', ['n' => $reward['points'], 'reward' => Loyalty::label($reward)]),
                        ])->all())
                        ->disableOptionWhen(fn (string $value, Customer $record): bool => (collect(Loyalty::rewards())->firstWhere('id', $value)['points'] ?? 0) > Loyalty::balance($record)),
                ])
                ->action(function (Customer $record, array $data): void {
                    try {
                        Loyalty::redeemInShop($record, $data['reward'], auth()->user());
                        Notification::make()->success()->title(__('loyalty.redeemed'))->send();
                    } catch (InvalidArgumentException) {
                        Notification::make()->danger()->title(__('loyalty.redeem_refused'))->send();
                    }
                }),
            Action::make('resetPoints')
                ->label(__('loyalty.reset'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('danger')
                ->visible(fn (Customer $record): bool => Loyalty::balance($record) > 0)
                ->authorize(fn (): bool => (bool) auth()->user()?->isOwner())
                ->requiresConfirmation()
                ->modalDescription(fn (Customer $record): string => __('loyalty.reset_ask', ['n' => Loyalty::balance($record)]))
                ->schema([TextInput::make('reason')->label(__('loyalty.reason'))->required()->maxLength(200)])
                ->action(function (Customer $record, array $data): void {
                    Loyalty::reset($record, $data['reason'], auth()->user());
                    Notification::make()->success()->title(__('admin.common.saved'))->send();
                }),
        ];
    }
}
