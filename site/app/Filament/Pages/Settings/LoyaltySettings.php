<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Resources\Customers\CustomerResource;
use App\Shop\Loyalty;
use App\Shop\Money;
use App\Shop\ShopSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Arr;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Loyalty points: the owner sets what a point costs, how points are used (a value for every point, or discounts at a
 * number of points), the limits, the gifts and the expiry, sees what it costs the shop, and turns each part on. Here they can also set every customer back to zero.
 */
class LoyaltySettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static ?int $navigationSort = 6;

    protected static ?string $slug = 'settings/loyalty';

    public static function getNavigationLabel(): string
    {
        return __('loyalty.title');
    }

    public function getTitle(): string
    {
        return __('loyalty.title');
    }

    protected static function keys(): array
    {
        return [
            'loyalty.enabled',
            'loyalty.points_per_jod',
            'loyalty.redeem',
            'loyalty.way',
            'loyalty.value_points',
            'loyalty.value_jod',
            'loyalty.min_points',
            'loyalty.rewards',
            'loyalty.max_percent',
            'loyalty.gifts_on',
            'loyalty.gifts',
            'loyalty.expiry_months',
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('customers')->label(__('loyalty.customers'))->icon(Heroicon::OutlinedUsers)->color('gray')
                ->url(CustomerResource::getUrl()),
            Action::make('resetAll')->label(__('loyalty.reset_all'))->icon(Heroicon::OutlinedArrowPath)->color('danger')
                ->authorize(fn (): bool => static::canAccess())
                ->requiresConfirmation()
                ->modalDescription(__('loyalty.reset_all_ask'))
                ->schema([TextInput::make('reason')->label(__('loyalty.reason'))->required()->maxLength(200)])
                ->action(function (array $data): void {
                    $count = Loyalty::resetAll($data['reason'], auth()->user());
                    Notification::make()->success()->title(__('loyalty.reset_done', ['n' => $count]))->send();
                }),
        ];
    }

    public function form(Schema $schema): Schema
    {
        // Live, so the example and the cost follow what is typed
        $field = fn (string $key, float $min, float $max): TextInput => TextInput::make('loyalty.'.$key)
            ->label(__('loyalty.settings.'.$key))->numeric()->minValue($min)->maxValue($max)->live(debounce: 500);
        $byValue = fn (Get $get): bool => $get('loyalty.way') === 'value';
        $bySteps = fn (Get $get): bool => ! $byValue($get);

        return $schema->statePath('data')->components([
            Section::make(__('loyalty.title'))->description(__('loyalty.settings.intro'))->schema([
                Toggle::make('loyalty.enabled')->label(__('loyalty.settings.enabled'))->live(),
            ]),
            Section::make(__('loyalty.settings.earn_h'))->schema([
                $field('points_per_jod', 0.01, 1000)->step(0.01)->required(fn (Get $get): bool => (bool) $get('loyalty.enabled')),
            ]),
            Section::make(__('loyalty.settings.redeem_h'))->description(__('loyalty.settings.redeem_l'))->columns(2)->schema([
                Toggle::make('loyalty.redeem')->label(__('loyalty.settings.redeem'))->live()->columnSpanFull(),
                Radio::make('loyalty.way')->label(__('loyalty.settings.way'))->live()->required()->columnSpanFull()
                    ->options(['value' => __('loyalty.settings.way_value'), 'steps' => __('loyalty.settings.way_steps')]),
                $field('value_points', 1, 1000000)->integer()->visible($byValue)->required(),
                $field('value_jod', 0.01, 1000)->step(0.01)->suffix(__('shop.jod'))->visible($byValue)->required(fn (Get $get): bool => (bool) $get('loyalty.redeem')),
                Placeholder::make('example')->label(__('loyalty.settings.example'))->visible($byValue)->columnSpanFull()
                    ->content(fn (Get $get): string => self::example((float) $get('loyalty.value_points'), (float) $get('loyalty.value_jod'))),
                Repeater::make('loyalty.rewards')->hiddenLabel()->visible($bySteps)->columnSpanFull()
                    ->addActionLabel(__('loyalty.settings.reward_add'))
                    ->reorderable(false)
                    ->defaultItems(0)
                    ->minItems(fn (Get $get): int => $get('loyalty.redeem') ? 1 : 0)
                    ->maxItems(20)
                    ->validationMessages(['min' => __('loyalty.settings.reward_needed')])
                    ->columns(2)
                    ->schema([
                        TextInput::make('points')->label(__('loyalty.points'))->integer()->minValue(1)->maxValue(1000000)->required()->live(debounce: 500),
                        Select::make('type')->label(__('loyalty.settings.type'))->selectablePlaceholder(false)->default('amount')->required()->live()
                            ->options(['amount' => __('loyalty.settings.type_amount'), 'percent' => __('loyalty.settings.type_percent')]),
                        TextInput::make('value')->label(__('loyalty.settings.value'))->numeric()->minValue(0.01)->step(0.01)->required()->live(debounce: 500)
                            ->maxValue(fn (Get $get): int => $get('type') === 'percent' ? 100 : 1000)
                            ->suffix(fn (Get $get): string => $get('type') === 'percent' ? '%' : __('shop.jod')),
                        TextInput::make('max')->label(__('loyalty.settings.step_max'))->helperText(__('loyalty.settings.step_max_help'))
                            ->visible(fn (Get $get): bool => $get('type') === 'percent')
                            ->numeric()->minValue(0.01)->maxValue(1000)->step(0.01)->suffix(__('shop.jod'))->live(debounce: 500),
                        TextInput::make('title')->label(__('loyalty.settings.reward_title'))->helperText(__('loyalty.settings.title_help'))->maxLength(80),
                        Hidden::make('id'),
                    ]),
            ]),
            Section::make(__('loyalty.settings.limits_h'))->columns(2)->schema([
                $field('min_points', 1, 1000000)->integer()->visible($byValue)->helperText(__('loyalty.settings.min_help')),
                $field('max_percent', 1, 100)->integer()->helperText(__('loyalty.settings.max_help')),
            ]),
            Section::make(__('loyalty.settings.cost_h'))->schema([
                Placeholder::make('cost')->hiddenLabel()->content(fn (Get $get): HtmlString => self::costText((array) $get('loyalty'))),
            ]),
            Section::make(__('loyalty.settings.gifts_h'))->description(__('loyalty.settings.gifts_l'))->schema([
                Toggle::make('loyalty.gifts_on')->label(__('loyalty.settings.gifts_on'))->live(),
                Repeater::make('loyalty.gifts')->hiddenLabel()
                    ->addActionLabel(__('loyalty.settings.gift_add'))
                    ->reorderable(false)
                    ->defaultItems(0)
                    ->minItems(fn (Get $get): int => $get('loyalty.gifts_on') ? 1 : 0)
                    ->maxItems(20)
                    ->validationMessages(['min' => __('loyalty.settings.gift_needed')])
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')->label(__('loyalty.settings.gift_title'))->required()->maxLength(80),
                        TextInput::make('points')->label(__('loyalty.points'))->integer()->minValue(1)->maxValue(1000000)->required(),
                        Hidden::make('id'),
                    ]),
            ]),
            Section::make(__('loyalty.settings.expiry_h'))->schema([
                $field('expiry_months', 1, 120)->integer()->helperText(__('loyalty.settings.expiry_help')),
            ]),
        ]);
    }

    protected function prepare(array $values): array
    {
        // The other way's fields are not on the page: what was saved for it stays
        $hidden = $values['loyalty.way'] === 'value' ? ['loyalty.rewards'] : ['loyalty.value_points', 'loyalty.value_jod', 'loyalty.min_points'];
        $kept = Arr::only(ShopSettings::current(), $hidden);

        $id = fn (array $row): string => filled($row['id'] ?? null) ? (string) $row['id'] : Str::lower(Str::random(8));

        return collect($values)->map(fn (mixed $value, string $key): array|bool|float|int|string|null => match (true) {
            array_key_exists($key, $kept) => $kept[$key],
            in_array($key, ['loyalty.enabled', 'loyalty.redeem', 'loyalty.gifts_on'], true) => (bool) $value,
            $key === 'loyalty.way' => (string) $value,
            $key === 'loyalty.rewards' => collect($value)->map(fn (array $reward): array => [
                'id' => $id($reward),
                'title' => filled($reward['title'] ?? null) ? trim($reward['title']) : null,
                'points' => (int) $reward['points'],
                'type' => $reward['type'] === 'percent' ? 'percent' : 'amount',
                'value' => round((float) $reward['value'], 2),
                'max' => $reward['type'] === 'percent' && filled($reward['max'] ?? null) ? round((float) $reward['max'], 2) : null,
            ])->values()->all(),
            $key === 'loyalty.gifts' => collect($value)->map(fn (array $gift): array => [
                'id' => $id($gift), 'title' => trim($gift['title']), 'points' => (int) $gift['points'],
            ])->values()->all(),
            blank($value) => null,
            in_array($key, ['loyalty.points_per_jod', 'loyalty.value_jod'], true) => round((float) $value, 2),
            default => (int) $value,
        })->all();
    }

    /** "20 points = 10.00 JOD off", from what is typed now. */
    private static function example(float $points, float $jod): string
    {
        if ($points < 1 || $jod <= 0) {
            return __('loyalty.settings.example_none');
        }

        $times = $points < 20 ? (int) ceil(20 / $points) : 1;

        return __('loyalty.rule', ['n' => (int) $points * $times, 'reward' => __('loyalty.off', ['amount' => Money::format($jod * $times)])]);
    }

    /** @param  array<string, mixed>  $rules */
    private static function costText(array $rules): HtmlString
    {
        $lines = array_map(function (array $cost): string {
            $back = rtrim(rtrim(number_format($cost['back'], 2), '0'), '.');
            $text = e(($cost['label'] ? $cost['label'].': ' : '').__('loyalty.settings.cost', ['x' => $back]));

            return $cost['back'] > 10 ? '<p style="color:#b42318;font-weight:700">⚠️ '.$text.'<br>'.e(__('loyalty.settings.cost_high')).'</p>' : "<p>{$text}</p>";
        }, Loyalty::costs($rules));

        $gifts = ($rules['gifts_on'] ?? false) ? '<p>'.e(__('loyalty.settings.cost_gifts')).'</p>' : '';

        return new HtmlString('<div style="display:grid;gap:8px">'.(implode('', $lines) ?: '<p>'.e(__('loyalty.settings.cost_none')).'</p>').$gifts.'</div>');
    }
}
