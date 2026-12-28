<?php

namespace App\Filament\Pages\Settings;

use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

/**
 * When the shop takes advance bookings: hours per weekday and the limits (docs/BRIEF.md 8.9).
 */
class BookingSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'settings/bookings';

    public static function getNavigationLabel(): string
    {
        return __('booking.settings');
    }

    public function getTitle(): string
    {
        return __('booking.settings');
    }

    protected static function keys(): array
    {
        return ['booking.days', 'booking.slot_minutes', 'booking.capacity', 'booking.horizon_days', 'booking.notice_hours'];
    }

    public function form(Schema $schema): Schema
    {
        $number = fn (string $key, int $min, int $max): TextInput => TextInput::make('booking.'.$key)
            ->label(__('booking.'.$key))->integer()->minValue($min)->maxValue($max)->required();
        $time = fn (string $path, string $label): TimePicker => TimePicker::make($path)->label($label)->seconds(false)->required();

        return $schema->statePath('data')->components([
            Section::make(__('booking.settings'))->description(__('booking.settings_intro'))->columns(2)->schema([
                $number('slot_minutes', 15, 480),
                $number('capacity', 1, 10),
                $number('horizon_days', 1, 365),
                $number('notice_hours', 0, 168),
            ]),
            Section::make(__('booking.days_h'))->schema(collect(__('booking.weekdays'))->map(
                fn (string $name, int $day): Grid => Grid::make(['default' => 2, 'md' => 3])->schema([
                    Toggle::make("booking.days.{$day}.open")->label($name)->inline(false)->columnSpan(['default' => 2, 'md' => 1]),
                    $time("booking.days.{$day}.from", __('booking.from')),
                    $time("booking.days.{$day}.to", __('booking.to')),
                ])
            )->values()->all()),
        ]);
    }

    protected function prepare(array $values): array
    {
        $values['booking.days'] = collect($values['booking.days'])->sortKeys()->map(fn (array $day): array => [
            'open' => (bool) $day['open'],
            'from' => Str::substr($day['from'], 0, 5),
            'to' => Str::substr($day['to'], 0, 5),
        ])->values()->all();

        foreach (['slot_minutes', 'capacity', 'horizon_days', 'notice_hours'] as $key) {
            $values['booking.'.$key] = (int) $values['booking.'.$key];
        }

        return $values;
    }

    protected function check(array $values): array
    {
        return collect($values['booking.days'])
            ->filter(fn (array $day): bool => $day['open'] && $day['to'] <= $day['from'])
            ->mapWithKeys(fn (array $day, int $index): array => ["data.booking.days.{$index}.to" => __('booking.hours_order')])
            ->all();
    }
}
