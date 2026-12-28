<?php

namespace App\Filament\Resources\Bookings\Pages;

use App\Filament\Resources\Bookings\BookingActions;
use App\Filament\Resources\Bookings\BookingResource;
use App\Models\Booking;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListBookings extends ListRecords
{
    protected static string $resource = BookingResource::class;

    protected function getHeaderActions(): array
    {
        return [BookingActions::close(), BookingActions::open()];
    }

    public function getTabs(): array
    {
        return [
            'open' => Tab::make(__('booking.tabs.open'))->modifyQueryUsing(fn (Builder $query): Builder => $query->active()),
            'waiting' => Tab::make(__('booking.tabs.waiting'))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->waiting())
                ->badge(fn (): int => Booking::waiting()->count())
                ->badgeColor('warning'),
            'all' => Tab::make(__('booking.tabs.all')),
        ];
    }
}
