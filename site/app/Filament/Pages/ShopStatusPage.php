<?php

namespace App\Filament\Pages;

use App\Enums\Permission;
use App\Shop\ShopStatus;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Computed;

/**
 * The shop status (open, busy or paused) for the owner and the staff alike. The same status is set from the live
 * orders screen and the app; each change is recorded with who made it.
 *
 * @property-read Schema $form
 */
class ShopStatusPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?int $navigationSort = 0;

    protected static ?string $slug = 'shop-status';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->allows(Permission::OrdersStatus);
    }

    public static function getNavigationGroup(): string
    {
        return __('admin.nav.shop');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.shop_status.nav');
    }

    public function getTitle(): string
    {
        return __('admin.shop_status.title');
    }

    public function mount(): void
    {
        $state = ShopStatus::state();

        $this->form->fill([
            'status' => $state['status'],
            'extra_minutes' => $state['extra_minutes'] ?? 20,
            'duration' => '60',
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make(__('admin.shop_status.title'))->description(__('admin.shop_status.intro'))->schema([
                Placeholder::make('now')->label(__('admin.shop_status.now'))->content(fn (): string => $this->nowLabel()),
                Radio::make('status')->label(__('admin.shop_status.title'))->inline()->live()->required()->options([
                    ShopStatus::OPEN => __('admin.shop_status.open'),
                    ShopStatus::BUSY => __('admin.shop_status.busy'),
                    ShopStatus::PAUSED => __('admin.shop_status.paused'),
                ]),
                Select::make('extra_minutes')->label(__('admin.shop_status.extra'))
                    ->options(collect(ShopStatus::EXTRA_MINUTES)->mapWithKeys(fn (int $m): array => [$m => '+'.$m.' '.__('ops.min')])->all())
                    ->visible(fn (Get $get): bool => $get('status') === ShopStatus::BUSY)
                    ->required(fn (Get $get): bool => $get('status') === ShopStatus::BUSY),
                Select::make('duration')->label(__('admin.shop_status.duration'))
                    ->options([
                        '30' => __('admin.shop_status.minutes', ['m' => 30]),
                        '60' => __('admin.shop_status.hours', ['h' => 1]),
                        '120' => __('admin.shop_status.hours', ['h' => 2]),
                        'manual' => __('admin.shop_status.until_off'),
                    ])
                    ->visible(fn (Get $get): bool => $get('status') === ShopStatus::BUSY)
                    ->required(fn (Get $get): bool => $get('status') === ShopStatus::BUSY),
            ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label(__('admin.shop_status.set'))->submit('save'),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();
        $busy = $state['status'] === ShopStatus::BUSY;
        $duration = $busy && $state['duration'] !== 'manual' ? (int) $state['duration'] : null;

        ShopStatus::change(
            $state['status'],
            $busy ? (int) $state['extra_minutes'] : null,
            $duration,
            auth()->user(),
            'admin',
        );

        $this->mount();

        Notification::make()->success()->title(__('admin.shop_status.saved'))->send();
    }

    #[Computed]
    public function changedLabel(): ?string
    {
        $state = ShopStatus::state();

        return $state['changed_by'] && $state['changed_at']
            ? __('admin.shop_status.changed', ['who' => $state['changed_by'], 'when' => Carbon::parse($state['changed_at'])->timezone(config('app.timezone'))->format('H:i')])
            : null;
    }

    private function nowLabel(): string
    {
        $state = ShopStatus::state();
        $label = __('admin.shop_status.'.$state['status']);

        if ($state['status'] === ShopStatus::BUSY) {
            $label .= ' · +'.$state['extra_minutes'].' '.__('ops.min');
            $label .= $state['ends_at']
                ? ' · '.__('admin.shop_status.time_left', ['m' => (int) ceil(($state['ends_at']->getTimestamp() - now()->getTimestamp()) / 60)])
                : ' · '.__('admin.shop_status.until_off');
        }

        return $label.($this->changedLabel ? ' — '.$this->changedLabel : '');
    }
}
