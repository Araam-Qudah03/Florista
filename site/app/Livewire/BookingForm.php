<?php

namespace App\Livewire;

use App\Models\Booking;
use App\Models\Product;
use App\Shop\BookingRefused;
use App\Shop\Bookings;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The customer's booking request: the date typed as day/month/year, then a free time, then name and phone
 * (the approved prototype's booking page, BRIEF 8.9). The shop confirms it later.
 */
class BookingForm extends Component
{
    #[Locked]
    public int $productId;

    public string $dateText = '';

    public string $time = '';

    public string $name = '';

    public string $phone = '';

    public string $notes = '';

    #[Locked]
    public ?string $reference = null;

    public function mount(Product $product): void
    {
        $this->productId = $product->id;
    }

    public function updatedDateText(): void
    {
        $this->time = '';
        $this->resetErrorBag(['dateText', 'time']);

        if (trim($this->dateText) !== '') {
            [, $problem] = $this->readDay();

            // Half a date is not a mistake yet: say nothing while the customer is still typing
            if ($problem && preg_match('/\D\d{4}$/', Bookings::digits($this->dateText))) {
                $this->addError('dateText', $problem);
            }
        }
    }

    public function pick(string $time): void
    {
        $this->time = $time;
        $this->resetErrorBag('time');
    }

    public function send(): void
    {
        // A second tap while the first one was on its way
        if ($this->reference) {
            return;
        }

        // Arabic digits, spaces and the country code are fine: 07XXXXXXXX is what is kept
        $this->phone = (string) preg_replace('/^(?:\+|00)?9620?(?=7\d{8}$)/', '0', str_replace('-', '', Bookings::digits($this->phone)));

        $data = $this->validate([
            'dateText' => [function (string $attribute, mixed $value, Closure $fail): void {
                if ($problem = $this->readDay()[1]) {
                    $fail($problem);
                }
            }],
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'phone' => ['required', 'regex:/^07\d{8}$/'],
            'notes' => ['nullable', 'string', 'max:400'],
        ], ['phone.regex' => __('checkout.bad_phone')], ['name' => __('booking.name'), 'phone' => __('booking.phone'), 'notes' => __('booking.notes')]);

        if ($this->time === '') {
            $this->addError('time', __('booking.pick_time'));

            return;
        }

        $key = 'booking:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('time', __('booking.throttled'));

            return;
        }

        try {
            $booking = Bookings::create(Product::findOrFail($this->productId), $this->readDay()[0], $this->time, [
                'name' => trim($data['name']),
                'phone' => $data['phone'],
                'notes' => trim((string) $data['notes']) ?: null,
                'date_text' => mb_substr(trim($this->dateText), 0, 20),
            ]);
        } catch (BookingRefused $e) {
            $this->time = '';
            $this->addError('time', $e->getMessage());

            return;
        }

        RateLimiter::hit($key, 3600);
        $this->reference = $booking->reference;
        $this->js('window.scrollTo({ top: 0, behavior: "smooth" })');
    }

    public function render(): View
    {
        $day = $this->reference || $this->dateText === '' ? null : $this->readDay()[0];

        return view('livewire.booking-form', [
            'product' => Product::findOrFail($this->productId),
            'day' => $day,
            'times' => $day ? Bookings::times($day) : [],
            'booking' => $this->reference ? Booking::firstWhere('reference', $this->reference) : null,
        ]);
    }

    /**
     * The typed day, or what is wrong with it.
     *
     * @return array{0: Carbon|null, 1: string|null}
     */
    private function readDay(): array
    {
        try {
            $day = Bookings::parseDate($this->dateText);
            Bookings::checkDay($day);

            return [$day, null];
        } catch (BookingRefused $e) {
            return [null, $e->getMessage()];
        }
    }
}
