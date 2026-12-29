<?php

namespace Tests\Feature\Shop;

use App\Enums\BookingStatus;
use App\Livewire\BookingForm;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Shop\BookingRefused;
use App\Shop\Bookings;
use App\Shop\ShopSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        // A Monday, 09:00
        $this->travelTo(Carbon::parse('2027-01-04 09:00'));
        $category = Category::factory()->create();
        config(['shop.booking_categories' => [$category->id]]);
        $this->product = Product::factory()->create(['category_id' => $category->id, 'available' => true, 'listed_on_menu' => true]);
    }

    private function form(string $date = '10/01/2027', string $time = '12:00'): Testable
    {
        return Livewire::test(BookingForm::class, ['product' => $this->product])
            ->set('dateText', $date)->call('pick', $time)->set('name', 'سارة')->set('phone', '0791234567');
    }

    private function refusal(callable $work): ?string
    {
        try {
            $work();
        } catch (BookingRefused $e) {
            return $e->reason;
        }

        return null;
    }

    public function test_only_products_of_the_two_categories_have_a_booking_page(): void
    {
        $other = Product::factory()->create(['available' => true, 'listed_on_menu' => true]);

        $this->get(route('booking', $this->product))->assertOk()->assertSee(__('booking.title'));
        $this->get(route('booking', $other))->assertNotFound();

        $this->product->update(['available' => false]);
        $this->get(route('booking', $this->product))->assertNotFound();
    }

    public function test_the_menu_card_has_a_booking_button_only_where_booking_is_possible(): void
    {
        $other = Product::factory()->create(['available' => true, 'listed_on_menu' => true]);

        $this->get('/menu')->assertOk()
            ->assertSee('class="row-book" href="'.route('booking', $this->product).'"', false)
            ->assertDontSee(route('booking', $other).'"', false);
    }

    public function test_a_customer_books_and_the_shop_still_has_to_confirm(): void
    {
        $this->form('١٠-١-٢٠٢٧')->set('notes', 'سيارة بيضاء')->call('send')->assertHasNoErrors()->assertSee(__('booking.done'));

        $booking = Booking::sole();
        $this->assertSame(['2027-01-10', '12:00', BookingStatus::Pending, 'سيارة بيضاء'], [$booking->date->toDateString(), $booking->time, $booking->status, $booking->notes]);
        $this->assertSame($this->product->id, $booking->product_id);
        $this->assertCount(1, $booking->history);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function badDates(): array
    {
        return [
            'no such day' => ['31/02/2027', 'invalid'],
            'yesterday' => ['03/01/2027', 'past'],
            // 60 days: 4 January to 4 March
            'day 61' => ['05/03/2027', 'far'],
        ];
    }

    #[DataProvider('badDates')]
    public function test_a_wrong_date_says_what_is_wrong(string $typed, string $reason): void
    {
        $this->form($typed)->assertSee(__('booking.refused.'.$reason))->call('send')->assertHasErrors('dateText');
        $this->assertSame(0, Booking::count());
    }

    public function test_half_a_date_is_an_error_only_when_sent(): void
    {
        foreach (['10', '10/1', '10/01/20', 'soon'] as $typed) {
            $this->form($typed)->assertHasNoErrors('dateText')->call('send')->assertHasErrors('dateText')->assertSee(__('booking.refused.format'));
        }
    }

    public function test_the_phone_may_be_typed_the_way_people_type_it(): void
    {
        foreach (['٠٧٩ ١٢٣ ٤٥٦٧', '+962 79 123 4567', '00962791234567', '079-123-4567'] as $i => $typed) {
            $this->form(time: (12 + $i).':00')->set('phone', $typed)->call('send')->assertHasNoErrors();
        }

        $this->assertSame(['0791234567'], Booking::pluck('phone')->unique()->all());
    }

    public function test_a_second_tap_sends_nothing_twice(): void
    {
        ShopSettings::set('booking.capacity', 3);
        $this->form()->call('send')->call('send')->assertHasNoErrors()->assertSee(__('booking.done'));

        $this->assertSame(1, Booking::count());
    }

    public function test_a_longer_booking_never_overlaps_one_made_before_the_change(): void
    {
        $this->form(time: '12:00')->call('send');
        Bookings::close('2027-01-10', '17:00', null, User::factory()->owner()->create());
        ShopSettings::set('booking.slot_minutes', 90);

        $states = collect(Bookings::times(Carbon::parse('2027-01-10')))->pluck('state', 'time');
        // 10:00, 11:30, 13:00, 14:30, 16:00, 17:30…
        $this->assertSame(
            [Bookings::FREE, Bookings::FULL, Bookings::FULL, Bookings::FREE, Bookings::BLOCKED, Bookings::BLOCKED, Bookings::FREE],
            $states->only(['10:00', '11:30', '13:00', '14:30', '16:00', '17:30', '19:00'])->values()->all(),
        );
    }

    public function test_a_hidden_category_cannot_be_booked(): void
    {
        $this->product->category->update(['visible' => false]);

        $this->get(route('booking', $this->product))->assertNotFound();
        $this->form()->call('send')->assertHasErrors('time');
    }

    public function test_the_last_allowed_day_can_be_booked(): void
    {
        $this->form('04/03/2027')->call('send')->assertHasNoErrors();
    }

    public function test_the_form_needs_a_time_a_name_and_a_jordanian_mobile(): void
    {
        $this->form(time: '')->call('send')->assertHasErrors('time');
        $this->form()->set('phone', '12345')->set('name', '')->call('send')->assertHasErrors(['phone', 'name']);
        $this->assertSame(0, Booking::count());
    }

    public function test_the_times_follow_the_hours_the_notice_and_the_bookings(): void
    {
        $times = collect(Bookings::times(today()))->pluck('state', 'time');
        $this->assertSame(['10:00', '21:00', 12], [$times->keys()->first(), $times->keys()->last(), $times->count()]);
        $this->assertSame([Bookings::SOON, Bookings::FREE], [$times['11:00'], $times['12:00']]);
        // The team needs no notice
        $this->assertSame(Bookings::FREE, collect(Bookings::times(today(), forTeam: true))->firstWhere('time', '10:00')['state']);

        ShopSettings::set('booking.days', array_replace(config('shop.booking.days'), [1 => ['open' => false, 'from' => '10:00', 'to' => '22:00']]));
        $this->assertSame('closed', $this->refusal(fn () => Bookings::checkDay(today())));
    }

    public function test_a_taken_time_is_refused_until_it_is_free_again(): void
    {
        $this->form()->call('send')->assertHasNoErrors();
        $this->form()->call('send')->assertHasErrors('time')->assertSee(__('booking.refused.taken'));
        $this->assertSame(1, Booking::count());

        Bookings::setStatus(Booking::sole(), BookingStatus::Rejected, User::factory()->owner()->create());
        $this->form()->call('send')->assertHasNoErrors();

        // The rejected one cannot come back to a time someone else now holds
        $rejected = Booking::firstWhere('status', BookingStatus::Rejected);
        $this->assertSame('taken', $this->refusal(fn () => Bookings::setStatus($rejected, BookingStatus::Pending, User::factory()->owner()->create())));
        $this->assertSame(BookingStatus::Rejected, $rejected->fresh()->status);
    }

    public function test_the_capacity_setting_allows_more_at_the_same_time(): void
    {
        ShopSettings::set('booking.capacity', 2);

        $this->form()->call('send')->assertHasNoErrors();
        $this->form()->call('send')->assertHasNoErrors();
        $this->form()->call('send')->assertHasErrors('time');
    }

    public function test_closed_days_and_times_take_no_new_bookings_and_keep_the_old(): void
    {
        $owner = User::factory()->owner()->create();
        $this->form()->call('send');
        Bookings::close('2027-01-10', null, 'عطلة', $owner);
        Bookings::close('2027-01-11', '12:00', null, $owner);

        $this->form()->assertSee(__('booking.refused.blocked_day'));
        $this->form('11/01/2027')->call('send')->assertHasErrors('time')->assertSee(__('booking.refused.blocked'));
        $this->assertSame(BookingStatus::Pending, Booking::sole()->status);
    }

    public function test_a_suggested_time_is_held_and_the_first_request_is_kept(): void
    {
        $owner = User::factory()->owner()->create();
        $this->form()->call('send');
        $booking = Booking::sole();

        Bookings::move($booking, Carbon::parse('2027-01-12'), '15:00', $owner, suggest: true);
        $this->assertSame([BookingStatus::Suggested, '2027-01-12', '2027-01-10', '12:00'], [
            $booking->status, $booking->date->toDateString(), $booking->requested_date->toDateString(), $booking->requested_time,
        ]);
        $this->form('12/01/2027', '15:00')->call('send')->assertHasErrors('time');
        $this->form()->call('send')->assertHasNoErrors();

        $this->assertSame('same', $this->refusal(fn () => Bookings::move($booking, Carbon::parse('2027-01-12'), '15:00', $owner)));

        Bookings::setStatus($booking, BookingStatus::Confirmed, $owner);
        $this->assertSame('stale', $this->refusal(fn () => Bookings::move($booking, Carbon::parse('2027-01-13'), '15:00', $owner, suggest: true)));
        $this->assertSame('stale', $this->refusal(fn () => Bookings::setStatus($booking, BookingStatus::Rejected, $owner)));
        $this->assertCount(3, $booking->fresh()->history);
    }

    public function test_one_visitor_cannot_fill_the_calendar(): void
    {
        foreach (['12:00', '13:00', '14:00', '15:00', '16:00'] as $time) {
            $this->form(time: $time)->call('send')->assertHasNoErrors();
        }

        $this->form(time: '17:00')->call('send')->assertHasErrors('time')->assertSee(__('booking.throttled'));
        $this->assertSame(5, Booking::count());
    }
}
