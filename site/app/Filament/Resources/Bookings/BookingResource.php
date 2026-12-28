<?php

namespace App\Filament\Resources\Bookings;

use App\Enums\BookingStatus;
use App\Filament\Resources\Bookings\Pages\ListBookings;
use App\Models\Booking;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Advance bookings (car decoration, opening stands): the list with the same buttons as the app.
 */
class BookingResource extends Resource
{
    protected static ?string $model = Booking::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return __('booking.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('booking.plural');
    }

    public static function getNavigationGroup(): string
    {
        return __('admin.nav.orders');
    }

    public static function getNavigationBadge(): ?string
    {
        $waiting = Booking::waiting()->count();

        return $waiting > 0 ? (string) $waiting : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort(fn ($query) => $query->orderBy('date')->orderBy('time'))
            ->poll('5s')
            ->columns([
                TextColumn::make('date')
                    ->label(__('booking.when'))
                    ->formatStateUsing(fn (Booking $record): string => $record->whenLabel())
                    ->description(fn (Booking $record): ?string => ($when = $record->requestedLabel()) ? __('booking.requested', ['when' => $when]) : null)
                    ->weight('bold')
                    ->sortable(),
                TextColumn::make('product_ar')
                    ->label(__('booking.product'))
                    ->formatStateUsing(fn (Booking $record): string => $record->productName())
                    ->description(fn (Booking $record): ?string => $record->notes)
                    ->searchable(['product_ar', 'product_en'])
                    ->wrap(),
                TextColumn::make('name')
                    ->label(__('booking.customer'))
                    ->description(fn (Booking $record): string => $record->phone)
                    ->searchable(['name', 'phone']),
                TextColumn::make('status')->label(__('booking.status_h'))->badge(),
                TextColumn::make('reference')->label(__('booking.reference'))->searchable()->visibleFrom('md'),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('booking.status_h'))->options(BookingStatus::class)->multiple(),
            ])
            ->recordActions(BookingActions::all());
    }

    public static function getPages(): array
    {
        return ['index' => ListBookings::route('/')];
    }
}
