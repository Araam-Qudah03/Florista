<?php

namespace App\Filament\Pages\Settings;

use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Delivery pricing (admin-audit.md "Delivery pricing"): flat fee per driving-distance band, blocked past the last
 * band; the store location the distance starts from; pickup on or off.
 */
class DeliverySettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'settings/delivery';

    public static function getNavigationLabel(): string
    {
        return __('admin.settings.delivery');
    }

    public function getTitle(): string
    {
        return __('admin.settings.delivery');
    }

    protected static function keys(): array
    {
        return [
            'delivery.enabled',
            'pickup.enabled',
            'delivery.bands',
            'delivery.origin.lat',
            'delivery.origin.lng',
            'delivery.origin.address',
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make(__('admin.settings.delivery'))->description(__('admin.settings.delivery_intro'))->columns(2)->schema([
                Toggle::make('delivery.enabled')->label(__('admin.settings.delivery_on')),
                Toggle::make('pickup.enabled')->label(__('admin.settings.pickup_on')),
            ]),
            Section::make(__('admin.settings.bands'))->schema([
                Repeater::make('delivery.bands')->hiddenLabel()
                    ->addActionLabel(__('admin.settings.band'))
                    ->reorderable(false)
                    ->minItems(1)
                    ->columns(3)
                    ->schema([
                        TextInput::make('from')->label(__('admin.settings.band_from'))->numeric()->minValue(0)->maxValue(200)->step(0.1)->required(),
                        TextInput::make('to')->label(__('admin.settings.band_to'))->numeric()->minValue(0.1)->maxValue(200)->step(0.1)->required(),
                        TextInput::make('fee')->label(__('admin.settings.band_fee'))->numeric()->minValue(0)->maxValue(100)->step(0.05)->required(),
                    ]),
            ]),
            Section::make(__('admin.settings.origin'))->description(__('admin.settings.origin_help'))->columns(2)->schema([
                TextInput::make('delivery.origin.lat')->label(__('admin.settings.lat'))->numeric()->minValue(-90)->maxValue(90),
                TextInput::make('delivery.origin.lng')->label(__('admin.settings.lng'))->numeric()->minValue(-180)->maxValue(180),
                TextInput::make('delivery.origin.address')->label(__('admin.settings.origin_address'))->maxLength(200)->columnSpanFull(),
            ]),
        ]);
    }

    protected function check(array $values): array
    {
        $previousTo = null;

        foreach (array_values($values['delivery.bands'] ?? []) as $band) {
            $from = (float) $band['from'];
            $to = (float) $band['to'];

            if ($to <= $from || ($previousTo !== null && $from < $previousTo)) {
                return ['data.delivery.bands' => __('admin.settings.bands_order')];
            }

            $previousTo = $to;
        }

        return [];
    }

    /**
     * Bands are kept as numbers, in order of distance.
     */
    protected function prepare(array $values): array
    {
        $values['delivery.bands'] = collect($values['delivery.bands'] ?? [])
            ->map(fn (array $band): array => ['from' => (float) $band['from'], 'to' => (float) $band['to'], 'fee' => round((float) $band['fee'], 2)])
            ->sortBy('from')
            ->values()
            ->all();

        return $values;
    }
}
