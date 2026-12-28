<?php

namespace Tests\Feature\Admin;

use App\Enums\BookingStatus;
use App\Filament\Pages\Settings\BookingSettings;
use App\Filament\Resources\Bookings\Pages\ListBookings;
use App\Models\Booking;
use App\Models\BookingBlock;
use App\Shop\Bookings;
use Livewire\Livewire;

class BookingAdminTest extends AdminTestCase
{
    public function test_the_list_confirms_suggests_and_rejects(): void
    {
        $this->asStaff();
        [$first, $second, $third] = collect(['11:00', '12:00', '13:00'])->map(fn (string $time) => Booking::factory()->create(['time' => $time]))->all();

        Livewire::test(ListBookings::class)
            ->assertCanSeeTableRecords([$first, $second, $third])
            ->callTableAction('confirmed', $first)
            ->callTableAction('rejected', $second)
            ->callTableAction('suggest', $third, ['date' => today()->addDays(7)->toDateString(), 'time' => '16:00'])
            ->assertHasNoTableActionErrors();

        $this->assertSame(
            [BookingStatus::Confirmed, BookingStatus::Rejected, BookingStatus::Suggested],
            [$first->fresh()->status, $second->fresh()->status, $third->fresh()->status],
        );
        $this->assertSame('16:00', $third->fresh()->time);
    }

    public function test_a_day_is_closed_from_the_list(): void
    {
        $this->asStaff();

        Livewire::test(ListBookings::class)->callAction('close', ['date' => today()->addDays(2)->toDateString()])->assertHasNoActionErrors();

        $this->assertNull(BookingBlock::sole()->time);
    }

    public function test_only_the_owner_sets_the_hours(): void
    {
        $this->asStaff();
        $this->get(BookingSettings::getUrl())->assertForbidden();

        $this->asOwner();
        Livewire::test(BookingSettings::class)
            ->set('data.booking.days.0.to', '09:00')->call('save')->assertHasErrors('data.booking.days.0.to')
            ->set('data.booking.days.0.to', '14:00')->set('data.booking.days.1.open', false)->set('data.booking.capacity', 2)
            ->call('save')->assertHasNoErrors();

        $sunday = today()->next('Sunday');
        $this->assertCount(4, Bookings::times($sunday));
        $this->assertSame([], Bookings::times($sunday->copy()->addDay()));
        $this->assertSame(2, config('shop.booking.capacity'));
    }
}
