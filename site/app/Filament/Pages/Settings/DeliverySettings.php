<?php

namespace App\Filament\Pages\Settings;

use App\Shop\AreaFinder;
use BackedEnum;
use Filament\Actions\Action;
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
 * Delivery pricing (admin-audit.md "Delivery pricing"): flat fee per driving-distance band, blocked past the last
 * band; fast delivery and the numbers behind the expected time; the store location the distance starts from; pickup
 * on or off.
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
            'delivery.bands',
            'delivery.express.enabled',
            'delivery.express.max_km',
            'delivery.express.minutes_from',
            'delivery.express.minutes_to',
            'delivery.base_minutes',
            'delivery.minutes_per_km',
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
            Section::make(__('admin.settings.zones'))->description(__('admin.settings.zones_help'))->schema([
                Repeater::make('delivery.zones')->hiddenLabel()
                    ->addActionLabel(__('admin.settings.zone_add'))
                    ->reorderable(false)
                    ->defaultItems(0)
                    ->maxItems(100)
                    ->columns(3)
                    ->schema([
                        TextInput::make('name')->label(__('admin.settings.zone_name'))->maxLength(60)->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (?string $state, Set $set) => $this->locateZone((string) $state, $set))
                            ->helperText(fn (Get $get): string => $get('lat') ? __('admin.settings.zone_found') : __('admin.settings.zone_type'))
                            ->hintAction(
                                Action::make('map')->label(__('admin.settings.zone_map'))->icon(Heroicon::OutlinedMapPin)
                                    ->visible(fn (Get $get): bool => filled($get('lat')))
                                    ->url(fn (Get $get): string => 'https://www.google.com/maps/search/?api=1&query='.$get('lat').','.$get('lng'), shouldOpenInNewTab: true),
                            ),
                        TextInput::make('fee')->label(__('admin.settings.band_fee'))->numeric()->minValue(0)->maxValue(100)->step(0.05)->required(),
                        TextInput::make('name_en')->label(__('admin.settings.area_name_en'))->maxLength(60),
                        TextInput::make('radius_km')->label(__('admin.settings.zone_radius'))->numeric()->minValue(0.5)->maxValue(60)->step(0.5)->default(3)->required(),
                        Hidden::make('lat'),
                        Hidden::make('lng'),
                    ]),
            ]),
            Section::make(__('admin.settings.bands'))->description(__('admin.settings.bands_help'))->schema([
                Repeater::make('delivery.bands')->hiddenLabel()
                    ->addActionLabel(__('admin.settings.band'))
                    ->reorderable(false)
                    ->minItems(1)
                    ->columns(3)
                    ->schema([
                        TextInput::make('name')->label(__('admin.settings.band_name'))->maxLength(60),
                        TextInput::make('name_en')->label(__('admin.settings.area_name_en'))->maxLength(60),
                        TextInput::make('from')->label(__('admin.settings.band_from'))->numeric()->minValue(0)->maxValue(200)->step(0.1)->required(),
                        TextInput::make('to')->label(__('admin.settings.band_to'))->numeric()->minValue(0.1)->maxValue(200)->step(0.1)->required(),
                        TextInput::make('fee')->label(__('admin.settings.band_fee'))->numeric()->minValue(0)->maxValue(100)->step(0.05)->required(),
                    ]),
            ]),
            Section::make(__('admin.settings.express'))->description(__('admin.settings.express_help'))->columns(3)->schema([
                Toggle::make('delivery.express.enabled')->label(__('admin.settings.express_on'))->columnSpanFull(),
                TextInput::make('delivery.express.max_km')->label(__('admin.settings.express_km'))->numeric()->minValue(0.5)->maxValue(200)->step(0.5)->required(),
                TextInput::make('delivery.express.minutes_from')->label(__('admin.settings.express_from'))->integer()->minValue(5)->maxValue(600)->required(),
                TextInput::make('delivery.express.minutes_to')->label(__('admin.settings.express_to'))->integer()->minValue(5)->maxValue(600)->required(),
            ]),
            Section::make(__('admin.settings.normal'))->description(__('admin.settings.normal_help'))->columns(2)->schema([
                TextInput::make('delivery.base_minutes')->label(__('admin.settings.base_minutes'))->integer()->minValue(0)->maxValue(600)->required(),
                TextInput::make('delivery.minutes_per_km')->label(__('admin.settings.minutes_per_km'))->numeric()->minValue(0.5)->maxValue(10)->step(0.1)->required(),
            ]),
            Section::make(__('admin.settings.origin'))->description(__('admin.settings.origin_help'))->columns(2)->schema([
                TextInput::make('delivery.origin.lat')->label(__('admin.settings.lat'))->numeric()->minValue(-90)->maxValue(90),
                TextInput::make('delivery.origin.lng')->label(__('admin.settings.lng'))->numeric()->minValue(-180)->maxValue(180),
                TextInput::make('delivery.origin.address')->label(__('admin.settings.origin_address'))->maxLength(200)->columnSpanFull(),
            ]),
        ]);
    }

    /**
     * The owner types only the area's name; its place and size come from Google Maps.
     */
    private function locateZone(string $name, Set $set): void
    {
        $area = blank($name) ? null : app(AreaFinder::class)->find($name);

        $set('lat', $area['lat'] ?? null);
        $set('lng', $area['lng'] ?? null);

        if ($area) {
            $set('radius_km', $area['radius_km']);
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

        $previousTo = null;

        foreach (array_values($values['delivery.bands'] ?? []) as $band) {
            $from = (float) $band['from'];
            $to = (float) $band['to'];

            if ($to <= $from || ($previousTo !== null && $from < $previousTo)) {
                return ['data.delivery.bands' => __('admin.settings.bands_order')];
            }

            $previousTo = $to;
        }

        if ((int) $values['delivery.express.minutes_to'] <= (int) $values['delivery.express.minutes_from']) {
            return ['data.delivery.express.minutes_to' => __('admin.settings.express_order')];
        }

        return [];
    }

    /**
     * The optional names that were filled in.
     *
     * @param  list<string>  $keys
     * @return array<string, string>
     */
    private static function names(array $row, array $keys): array
    {
        return array_filter(array_map(fn (mixed $name): string => trim((string) $name), array_intersect_key($row, array_flip($keys))), filled(...));
    }

    /**
     * Bands are kept as numbers, in order of distance.
     */
    protected function prepare(array $values): array
    {
        $values['delivery.zones'] = collect($values['delivery.zones'] ?? [])
            ->map(fn (array $zone): array => [
                'name' => trim((string) $zone['name']),
                ...self::names($zone, ['name_en']),
                'lat' => is_numeric($zone['lat'] ?? null) ? (float) $zone['lat'] : null,
                'lng' => is_numeric($zone['lng'] ?? null) ? (float) $zone['lng'] : null,
                'radius_km' => (float) $zone['radius_km'],
                'fee' => round((float) $zone['fee'], 2),
            ])
            ->values()
            ->all();

        $values['delivery.bands'] = collect($values['delivery.bands'] ?? [])
            ->map(fn (array $band): array => [...self::names($band, ['name', 'name_en']), 'from' => (float) $band['from'], 'to' => (float) $band['to'], 'fee' => round((float) $band['fee'], 2)])
            ->sortBy('from')
            ->values()
            ->all();

        foreach (['delivery.express.max_km', 'delivery.minutes_per_km'] as $key) {
            $values[$key] = (float) $values[$key];
        }
        foreach (['delivery.express.minutes_from', 'delivery.express.minutes_to', 'delivery.base_minutes'] as $key) {
            $values[$key] = (int) $values[$key];
        }

        return $values;
    }
}
