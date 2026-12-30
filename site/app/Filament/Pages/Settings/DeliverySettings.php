<?php

namespace App\Filament\Pages\Settings;

use App\Shop\AreaFinder;
use App\Shop\DeliveryPricing;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Everything about delivery (App\Shop\DeliveryQuote): the default preparation time; fast delivery with its switch,
 * area, distance, time and prices from kilometre to kilometre; normal delivery by area and, for other addresses, by
 * driving-distance band (admin-audit.md "Delivery pricing"), each with its days and hours; the store location the
 * distance starts from; pickup on or off.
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
            'delivery.zones',
            'delivery.prep_minutes',
            'delivery.express.enabled',
            'delivery.express.area',
            'delivery.express.bands',
            'delivery.express.max_km',
            'delivery.express.minutes_from',
            'delivery.express.minutes_to',
            'delivery.minutes_per_km',
            'delivery.origin.lat',
            'delivery.origin.lng',
            'delivery.origin.address',
        ];
    }

    public function form(Schema $schema): Schema
    {
        $fee = fn (): TextInput => TextInput::make('fee')->label(__('admin.settings.band_fee'))->numeric()->minValue(0)->maxValue(100)->step(0.05)->required();
        $from = fn (): TextInput => TextInput::make('from')->label(__('admin.settings.band_from'))->numeric()->minValue(0)->maxValue(200)->step(0.1)->required();
        $to = fn (): TextInput => TextInput::make('to')->label(__('admin.settings.band_to'))->numeric()->minValue(0.1)->maxValue(200)->step(0.1)->required();
        $radius = fn (string $name): TextInput => TextInput::make($name)->label(__('admin.settings.zone_radius'))->numeric()->minValue(0.5)->maxValue(60)->step(0.5)->default(3)->required();
        $area = 'delivery.express.area.';

        $express = Section::make(__('admin.settings.express'))->description(__('admin.settings.express_help'))->columns(3)->schema([
            Toggle::make('delivery.express.enabled')->label(__('admin.settings.express_on'))->columnSpanFull(),
            $this->areaName($area.'name', $area)->label(__('admin.settings.express_area')),
            $radius($area.'radius_km'),
            Hidden::make($area.'lat'),
            Hidden::make($area.'lng'),
            TextInput::make('delivery.express.max_km')->label(__('admin.settings.express_km'))->numeric()->minValue(0.5)->maxValue(200)->step(0.5)->required(),
            TextInput::make('delivery.express.minutes_from')->label(__('admin.settings.express_from'))->integer()->minValue(5)->maxValue(600)->required(),
            TextInput::make('delivery.express.minutes_to')->label(__('admin.settings.express_to'))->integer()->minValue(5)->maxValue(600)->required(),
            TextInput::make('delivery.minutes_per_km')->label(__('admin.settings.minutes_per_km'))->helperText(__('admin.settings.minutes_per_km_help'))->numeric()->minValue(0.5)->maxValue(10)->step(0.1)->required(),
            Repeater::make('delivery.express.bands')->label(__('admin.settings.express_bands'))
                ->addActionLabel(__('admin.settings.express_band_add'))
                ->reorderable(false)
                ->minItems(1)
                ->columns(3)
                ->columnSpanFull()
                ->schema([$from(), $to(), $fee()]),
        ]);

        return $schema->statePath('data')->components([
            Section::make(__('admin.settings.delivery'))->description(__('admin.settings.delivery_intro'))->columns(2)->schema([
                Toggle::make('delivery.enabled')->label(__('admin.settings.delivery_on')),
                Toggle::make('pickup.enabled')->label(__('admin.settings.pickup_on')),
                TextInput::make('delivery.prep_minutes')->label(__('admin.settings.prep'))->helperText(__('admin.settings.prep_help'))->integer()->minValue(0)->maxValue(1440)->required(),
            ]),
            $express,
            Section::make(__('admin.settings.zones'))->description(__('admin.settings.zones_help'))->schema([
                Repeater::make('delivery.zones')->hiddenLabel()
                    ->addActionLabel(__('admin.settings.zone_add'))
                    ->reorderable(false)
                    ->minItems(1)
                    ->maxItems(100)
                    ->columns(3)
                    ->schema([
                        $this->areaName('name')->label(__('admin.settings.zone_name')),
                        $fee(),
                        $radius('radius_km'),
                        Hidden::make('lat'),
                        Hidden::make('lng'),
                        CheckboxList::make('days')->label(__('admin.settings.days'))->helperText(__('admin.settings.days_help'))
                            ->options(__('booking.weekdays'))->columns(['default' => 2, 'sm' => 4, 'lg' => 7])->columnSpanFull(),
                    ]),
            ]),
            Section::make(__('admin.settings.origin'))->description(__('admin.settings.origin_help'))->columns(2)->schema([
                TextInput::make('delivery.origin.lat')->label(__('admin.settings.lat'))->numeric()->minValue(-90)->maxValue(90),
                TextInput::make('delivery.origin.lng')->label(__('admin.settings.lng'))->numeric()->minValue(-180)->maxValue(180),
                TextInput::make('delivery.origin.address')->label(__('admin.settings.origin_address'))->maxLength(200)->columnSpanFull(),
            ]),
        ]);
    }

    /**
     * The name of an area, found on the map as it is typed.
     *
     * @param  string  $at  where the area's other fields are, seen from the name
     */
    private function areaName(string $field, string $at = ''): TextInput
    {
        return TextInput::make($field)->maxLength(60)->required()
            ->live(onBlur: true)
            ->afterStateUpdated(fn (?string $state, Set $set) => $this->locateZone((string) $state, $set, $at))
            ->helperText(fn (Get $get): string => $get($at.'lat') ? __('admin.settings.zone_found') : __('admin.settings.zone_type'))
            ->hintAction(
                Action::make('map')->label(__('admin.settings.zone_map'))->icon(Heroicon::OutlinedMapPin)
                    ->visible(fn (Get $get): bool => filled($get($at.'lat')))
                    ->url(fn (Get $get): string => 'https://www.google.com/maps/search/?api=1&query='.$get($at.'lat').','.$get($at.'lng'), shouldOpenInNewTab: true),
            );
    }

    /**
     * The owner types only the area's name; its place and size come from Google Maps.
     */
    private function locateZone(string $name, Set $set, string $at): void
    {
        $area = blank($name) ? null : app(AreaFinder::class)->find($name);

        $set($at.'lat', $area['lat'] ?? null);
        $set($at.'lng', $area['lng'] ?? null);

        if ($area) {
            $set($at.'radius_km', $area['radius_km']);
        } elseif (filled($name)) {
            Notification::make()->danger()->title(__('admin.settings.zone_missing', ['name' => $name]))->send();
        }
    }

    protected function check(array $values): array
    {
        $names = collect($values['delivery.zones'])->pluck('name');

        foreach ($values['delivery.zones'] as $zone) {
            if ($zone['lat'] === null || $zone['lng'] === null) {
                return ['data.delivery.zones' => __('admin.settings.zone_missing', ['name' => $zone['name']])];
            }
        }

        if ($names->duplicates()->isNotEmpty()) {
            return ['data.delivery.zones' => __('admin.settings.zone_twice', ['name' => $names->duplicates()->first()])];
        }

        if (! self::inOrder($values['delivery.express.bands'])) {
            return ['data.delivery.express.bands' => __('admin.settings.bands_order')];
        }

        $area = $values['delivery.express.area'];

        if ($area['lat'] === null || $area['lng'] === null) {
            return ['data.delivery.express.area.name' => __('admin.settings.zone_missing', ['name' => $area['name']])];
        }

        if (max(array_column($values['delivery.express.bands'], 'to')) < $values['delivery.express.max_km']) {
            return ['data.delivery.express.bands' => __('admin.settings.express_bands_reach', ['km' => DeliveryPricing::kmLabel($values['delivery.express.max_km'])])];
        }

        if ((int) $values['delivery.express.minutes_to'] <= (int) $values['delivery.express.minutes_from']) {
            return ['data.delivery.express.minutes_to' => __('admin.settings.express_order')];
        }

        return [];
    }

    /**
     * Each distance starts at or after the end of the one before.
     *
     * @param  list<array{from: float, to: float}>  $bands
     */
    private static function inOrder(array $bands): bool
    {
        $previousTo = null;

        foreach ($bands as $band) {
            if ($band['to'] <= $band['from'] || ($previousTo !== null && $band['from'] < $previousTo)) {
                return false;
            }

            $previousTo = $band['to'];
        }

        return true;
    }

    /**
     * The delivery days of an area; every day is the same as none picked.
     *
     * @return array{days?: list<int>}
     */
    private static function keptDays(array $row): array
    {
        $days = collect($row['days'] ?? [])->map(fn (mixed $day): int => (int) $day)->filter(fn (int $day): bool => $day >= 0 && $day <= 6)->unique()->sort()->values()->all();

        return in_array(count($days), [0, 7], true) ? [] : ['days' => $days];
    }

    /**
     * An area as it is kept: its name, its place on the map and its size.
     *
     * @return array<string, mixed>
     */
    private static function place(array $area): array
    {
        return [
            'name' => trim((string) $area['name']),
            'lat' => is_numeric($area['lat'] ?? null) ? (float) $area['lat'] : null,
            'lng' => is_numeric($area['lng'] ?? null) ? (float) $area['lng'] : null,
            'radius_km' => (float) $area['radius_km'],
        ];
    }

    /**
     * Bands are kept as numbers, in order of distance.
     */
    protected function prepare(array $values): array
    {
        $values['delivery.zones'] = collect($values['delivery.zones'] ?? [])
            ->map(fn (array $zone): array => [
                ...self::place($zone),
                'fee' => round((float) $zone['fee'], 2),
                ...self::keptDays($zone),
            ])
            ->values()
            ->all();

        $values['delivery.express.bands'] = self::bands($values['delivery.express.bands'] ?? []);
        $values['delivery.express.area'] = self::place($values['delivery.express.area']);

        foreach (['delivery.express.max_km', 'delivery.minutes_per_km'] as $key) {
            $values[$key] = (float) $values[$key];
        }
        foreach (['delivery.prep_minutes', 'delivery.express.minutes_from', 'delivery.express.minutes_to'] as $key) {
            $values[$key] = (int) $values[$key];
        }

        return $values;
    }

    /**
     * Prices by distance as numbers, nearest first.
     *
     * @param  array<array-key, array<string, mixed>>  $bands
     * @return list<array<string, mixed>>
     */
    private static function bands(array $bands): array
    {
        return collect($bands)
            ->map(fn (array $band): array => [
                'from' => (float) $band['from'],
                'to' => (float) $band['to'],
                'fee' => round((float) $band['fee'], 2),
            ])
            ->sortBy('from')
            ->values()
            ->all();
    }
}
