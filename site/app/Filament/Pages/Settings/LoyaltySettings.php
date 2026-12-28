<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Resources\Customers\CustomerResource;
use App\Shop\Loyalty;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

/**
 * Loyalty points: the owner sets what a point costs, writes the discounts it buys, the limit and the
 * expiry, and turns them on. Here they can also set every customer back to zero.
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
            'loyalty.rewards',
            'loyalty.max_percent',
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
        $field = fn (string $key, float $min, float $max): TextInput => TextInput::make('loyalty.'.$key)
            ->label(__('loyalty.settings.'.$key))->numeric()->minValue($min)->maxValue($max);
        $needed = fn (Get $get): bool => (bool) $get('loyalty.enabled');

        return $schema->statePath('data')->components([
            Section::make(__('loyalty.title'))->description(__('loyalty.settings.intro'))->schema([
                Toggle::make('loyalty.enabled')->label(__('loyalty.settings.enabled'))->live(),
            ]),
            Section::make(__('loyalty.settings.earn_h'))->schema([
                $field('points_per_jod', 0.01, 1000)->step(0.01)->required($needed),
            ]),
            Section::make(__('loyalty.settings.spend_h'))->description(__('loyalty.settings.spend_help'))->schema([
                Repeater::make('loyalty.rewards')->hiddenLabel()
                    ->addActionLabel(__('loyalty.settings.reward_add'))
                    ->reorderable(false)
                    ->defaultItems(0)
                    ->minItems(fn (Get $get): int => $needed($get) ? 1 : 0)
                    ->maxItems(20)
                    ->validationMessages(['min' => __('loyalty.settings.reward_needed')])
                    ->columns(2)
                    ->schema([
                        TextInput::make('points')->label(__('loyalty.points'))->integer()->minValue(1)->maxValue(1000000)->required(),
                        Select::make('type')->label(__('loyalty.settings.type'))->selectablePlaceholder(false)->default('amount')->required()->live()
                            ->options(['amount' => __('loyalty.settings.type_amount'), 'percent' => __('loyalty.settings.type_percent')]),
                        TextInput::make('value')->label(__('loyalty.settings.value'))->numeric()->minValue(0.01)->step(0.01)->required()
                            ->maxValue(fn (Get $get): int => $get('type') === 'percent' ? 100 : 1000)
                            ->suffix(fn (Get $get): string => $get('type') === 'percent' ? '%' : __('shop.jod')),
                        TextInput::make('title')->label(__('loyalty.settings.reward_title'))->helperText(__('loyalty.settings.title_help'))->maxLength(80),
                        Hidden::make('id'),
                    ]),
                $field('max_percent', 1, 100)->integer()->helperText(__('loyalty.settings.max_help')),
            ]),
            Section::make(__('loyalty.settings.expiry_h'))->schema([
                $field('expiry_months', 1, 120)->integer()->helperText(__('loyalty.settings.expiry_help')),
            ]),
        ]);
    }

    protected function prepare(array $values): array
    {
        return collect($values)->map(fn (mixed $value, string $key): array|bool|float|int|null => match (true) {
            $key === 'loyalty.enabled' => (bool) $value,
            $key === 'loyalty.rewards' => collect($value)->map(fn (array $reward): array => [
                'id' => filled($reward['id'] ?? null) ? (string) $reward['id'] : Str::lower(Str::random(8)),
                'title' => filled($reward['title'] ?? null) ? trim($reward['title']) : null,
                'points' => (int) $reward['points'],
                'type' => $reward['type'] === 'percent' ? 'percent' : 'amount',
                'value' => round((float) $reward['value'], 2),
            ])->values()->all(),
            blank($value) => null,
            $key === 'loyalty.points_per_jod' => (float) $value,
            default => (int) $value,
        })->all();
    }
}
