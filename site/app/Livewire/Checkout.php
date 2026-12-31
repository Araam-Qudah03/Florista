<?php

namespace App\Livewire;

use App\Enums\OrderChannel;
use App\Enums\PaymentMethod;
use App\Shop\Cart;
use App\Shop\CustomerSession;
use App\Shop\DeliveryPricing;
use App\Shop\DeliveryQuote;
use App\Shop\DrivingDistance;
use App\Shop\Loyalty;
use App\Shop\Money;
use App\Shop\PlaceOrder;
use App\Shop\Push\StaffPush;
use App\Shop\ShopStatus;
use App\Shop\TableSession;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Checkout, as on Baianati Platform's /checkout: step 1 cart and order summary, then sign-in, then step 2 with the
 * delivery method (delivery / pickup, or the table or car of a QR sales unit), address, car
 * details for street units, notes, coupon and payment.
 *
 * "Confirm and pay" runs every check the platform runs, saves the order as Pending (App\Shop\PlaceOrder) and opens its
 * success and tracking page. Sign-in is name and phone in local and test builds until the WhatsApp code arrives;
 * there is no online card payment.
 */
class Checkout extends Component
{
    use WithFileUploads;

    /** 1 = cart, 2 = confirm and pay */
    public int $step = 1;

    public string $method = 'delivery';

    /** The kind of home delivery the customer picked (DeliveryQuote) */
    public string $deliveryType = DeliveryQuote::NORMAL;

    /** The customer tried fast delivery for this address: where it is refused, it cannot be picked again */
    #[Locked]
    public bool $fastTried = false;

    /** @var array{building: string, street: string, apartment: string, floor: string, directions: string, km: float|int|string} */
    public array $address = ['building' => '', 'street' => '', 'apartment' => '', 'floor' => '', 'directions' => '', 'km' => 4];

    /** @var array{building: string, street: string, apartment: string, floor: string, directions: string, km: float, lat?: float, lng?: float}|null */
    #[Locked]
    public ?array $savedAddress = null;

    /** @var array{lat: float, lng: float, km: float}|null The pin on the Google map, with the distance the site measured */
    #[Locked]
    public ?array $point = null;

    public bool $addressOpen = false;

    public bool $signInOpen = false;

    public string $name = '';

    public string $phone = '';

    /** @var array{name: string, phone: string}|null */
    public ?array $customer = null;

    public string $payment = 'cash';

    public string $notes = '';

    public string $carType = '';

    public string $carColor = '';

    public string $coupon = '';

    /** The customer pressed "use your points"; until then nothing is used */
    public bool $usePoints = false;

    /** What the points are used for (Loyalty::offer); empty = keep them */
    public string $reward = '';

    /** How many points, when every point has a value: as typed, checked on the server */
    public int|string|null $points = null;

    /** @var TemporaryUploadedFile|null */
    public $receipt = null;

    public function mount(): void
    {
        $this->method = $this->pickMethod(session('checkout.method'));
        $this->deliveryType = $this->pickType(session('checkout.delivery_type'));
        $this->fastTried = (bool) session('checkout.fast_tried');
        $customer = CustomerSession::current();
        $this->customer = $customer ? ['name' => $customer->name, 'phone' => $customer->phone] : null;
        $this->savedAddress = session('checkout.address');

        // An address saved before the map was switched on has no pin, so its distance is not a real one
        if (DrivingDistance::isOn() && ! isset($this->savedAddress['lat'])) {
            $this->savedAddress = null;
        }

        if ($this->savedAddress) {
            $this->address = $this->savedAddress;
            $this->point = isset($this->savedAddress['lat']) ? collect($this->savedAddress)->only(['lat', 'lng', 'km'])->all() : null;
        }
    }

    /* ---------- cart lines ---------- */

    public function increment(string $key): void
    {
        $line = $this->cart()->lines()->firstWhere('key', $key);
        if ($line) {
            $this->cart()->setQty($key, $line->qty + 1);
        }
        $this->cartChanged();
    }

    public function decrement(string $key): void
    {
        $line = $this->cart()->lines()->firstWhere('key', $key);
        if ($line) {
            $this->cart()->setQty($key, $line->qty - 1);
        }
        $this->cartChanged();
    }

    public function removeLine(string $key): void
    {
        $this->cart()->remove($key);
        $this->cartChanged();
    }

    /* ---------- steps and sign-in ---------- */

    /**
     * "Continue" on the cart step: every order is placed by a signed-in customer.
     */
    public function proceed(): void
    {
        if ($this->cart()->isEmpty()) {
            return;
        }

        if ($this->customer) {
            $this->step = 2;
        } else {
            $this->signInOpen = true;
        }
    }

    /**
     * Name and phone only. The WhatsApp code arrives in a later step; until then this runs in local builds and tests only.
     */
    public function signIn(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw ValidationException::withMessages(['phone' => __('shop.error')]);
        }

        $data = $this->validate([
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['required', 'regex:/^07\d{8}$/'],
        ], ['phone.regex' => __('checkout.bad_phone')], ['name' => __('checkout.name'), 'phone' => __('checkout.phone')]);

        $customer = CustomerSession::signIn($data['name'], $data['phone']);
        $this->customer = ['name' => $customer->name, 'phone' => $customer->phone];
        $this->signInOpen = false;
        $this->step = 2;
        // Signing in renews the session and its token; without it this page's next call is refused (419)
        $this->dispatch('csrf-renewed', token: csrf_token());
    }

    public function backToCart(): void
    {
        $this->step = 1;
    }

    public function updatedMethod(string $value): void
    {
        $this->method = $this->pickMethod($value);
        session(['checkout.method' => $this->method]);
        $this->resetValidation();
    }

    public function updatedDeliveryType(string $value): void
    {
        $this->deliveryType = $this->fastRefused() ? DeliveryQuote::NORMAL : $this->pickType($value);
        $this->fastTried = $this->fastTried || $this->deliveryType === DeliveryQuote::FAST;
        session(['checkout.delivery_type' => $this->deliveryType, 'checkout.fast_tried' => $this->fastTried]);
        $this->resetValidation('savedAddress');
    }

    public function updatedPayment(): void
    {
        $this->resetValidation(['payment', 'receipt']);
    }

    /** Opens the points with the largest discount ready (when points have a value), or keeps them all again. */
    public function togglePoints(): void
    {
        $this->usePoints = ! $this->usePoints;
        $value = $this->usePoints ? ($this->loyalty['value'] ?? null) : null;
        $this->reward = $value && $value['ok'] ? Loyalty::POINTS : '';
        $this->points = $value && $value['ok'] ? $value['max'] : null;
        $this->resetValidation('reward');
    }

    /* ---------- address ---------- */

    public function openAddress(): void
    {
        $this->resetValidation();
        $this->addressOpen = true;
    }

    /**
     * The customer moved the map: measures the road from the shop to the pin. A place without a delivery price is told to
     * the admin, who may add its area.
     *
     * @param  string  $place  the name of a search result, only for that message
     */
    public function setPoint(float $lat, float $lng, string $place = ''): void
    {
        $this->resetValidation('point');
        $this->point = null;

        if (! DrivingDistance::isOn() || abs($lat) > 90 || abs($lng) > 180) {
            return;
        }

        // Every new pin is a paid request to Google
        $km = RateLimiter::attempt(
            'driving-distance:'.request()->ip(),
            30,
            fn (): ?float => app(DrivingDistance::class)->kmTo($lat, $lng),
        );

        if (! is_float($km)) {
            $this->addError('point', __('checkout.map_no_distance'));

            return;
        }

        $this->point = ['lat' => round($lat, 6), 'lng' => round($lng, 6), 'km' => $km];

        $customer = CustomerSession::current();
        if ($customer && ! $this->draftQuote()->available() && ! app(DeliveryPricing::class)->rowFor($this->point)) {
            StaffPush::noDeliveryPrice($customer, $this->point, Str::limit(Str::squish($place), 80));
        }
    }

    public function saveAddress(): void
    {
        $mapOn = DrivingDistance::isOn();

        if ($mapOn && ! $this->point) {
            throw ValidationException::withMessages(['point' => __('checkout.map_need_point')]);
        }

        if (! $mapOn && ! config('shop.delivery.demo_distance')) {
            throw ValidationException::withMessages(['point' => __('checkout.map_failed')]);
        }

        $data = $this->validate([
            'address.building' => ['required', 'string', 'max:120'],
            'address.street' => ['required', 'string', 'max:120'],
            'address.apartment' => ['required', 'string', 'max:40'],
            'address.floor' => ['required', 'string', 'max:40'],
            'address.directions' => ['nullable', 'string', 'max:300'],
            'address.km' => ['required', 'numeric', 'min:0', 'max:1000'],
        ], [], $this->addressAttributes())['address'];

        $data['km'] = (float) $data['km'];
        $data = $mapOn ? [...$data, ...$this->point] : $data;
        $data['directions'] = (string) ($data['directions'] ?? '');
        $this->savedAddress = $data;
        $this->fastTried = $this->deliveryType === DeliveryQuote::FAST;
        session(['checkout.address' => $data, 'checkout.fast_tried' => $this->fastTried]);
        $this->addressOpen = false;
    }

    public function applyCoupon(): void
    {
        $this->validate(['coupon' => ['required', 'string', 'max:40']], [], ['coupon' => __('checkout.coupon')]);

        // No coupons are set up for this shop (source/admin-audit.md), so every code is refused.
        $this->addError('coupon', __('checkout.coupon_bad'));
    }

    /* ---------- confirm ---------- */

    /**
     * "Confirm and pay": checks the order as the platform does, saves it and opens its success page.
     */
    public function placeOrder(PlaceOrder $placeOrder): void
    {
        $customer = CustomerSession::current();

        if ($this->cart()->isEmpty() || ! $customer) {
            $this->customer = null;
            $this->step = 1;

            return;
        }

        if (! ShopStatus::acceptsOrders()) {
            throw ValidationException::withMessages(['closed' => __('orders.closed')]);
        }

        $channel = $this->channel();

        if (in_array($channel, ['delivery', 'pickup'], true) && ! in_array($channel, $this->methods(), true)) {
            throw ValidationException::withMessages(['method' => __('checkout.method_off')]);
        }

        if ($channel === 'delivery') {
            if (! $this->savedAddress) {
                $this->addressOpen = true;
                throw ValidationException::withMessages(['savedAddress' => __('checkout.need_addr')]);
            }
            // The owner may have turned fast delivery off since this page was opened
            if ($problem = DeliveryQuote::for($this->deliveryType, $this->savedAddress)->problem) {
                throw ValidationException::withMessages(['savedAddress' => $problem]);
            }
        }

        $this->validate([
            'carType' => [Rule::requiredIf($channel === 'street'), 'nullable', 'string', 'max:40'],
            'carColor' => [Rule::requiredIf($channel === 'street'), 'nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:500'],
            'payment' => ['required', Rule::in($this->paymentOptions())],
            'receipt' => [Rule::requiredIf($this->payment === 'cliq'), 'nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'carType.required' => __('checkout.need_car'),
            'carColor.required' => __('checkout.need_car'),
            'receipt.required' => __('checkout.need_receipt'),
        ], [
            'carType' => __('checkout.car_type'),
            'carColor' => __('checkout.car_color'),
            'notes' => __('checkout.notes'),
            'receipt' => __('checkout.cliq_file'),
        ]);

        $session = TableSession::current();
        $payment = PaymentMethod::from($this->payment);

        $order = $placeOrder->handle(
            customer: $customer,
            channel: OrderChannel::from($channel),
            payment: $payment,
            address: $channel === 'delivery' ? $this->savedAddress : null,
            unit: $session?->unit,
            tableCode: $session?->scannedCode,
            carType: trim($this->carType),
            carColor: trim($this->carColor),
            notes: trim($this->notes),
            receipt: $payment === PaymentMethod::Cliq ? $this->receipt : null,
            reward: $this->reward !== '' ? $this->reward : null,
            pointsDiscount: $this->totals['discount'],
            points: $this->reward === Loyalty::POINTS ? (int) $this->points : null,
            deliveryType: $this->deliveryType,
        );

        session(['order_placed' => $order->reference]);
        $this->dispatch('cart-updated', state: $this->cart()->state());
        $this->redirectRoute('orders.show', ['order' => $order->reference]);
    }

    /* ---------- figures ---------- */

    /**
     * Home delivery and pickup as switched on in the web admin (both ON today).
     *
     * @return list<string>
     */
    public function methods(): array
    {
        return array_values(array_filter([
            config('shop.delivery.enabled') ? 'delivery' : null,
            config('shop.pickup.enabled') ? 'pickup' : null,
        ]));
    }

    private function pickMethod(mixed $wanted): string
    {
        $methods = $this->methods();

        return in_array($wanted, $methods, true) ? $wanted : ($methods[0] ?? 'delivery');
    }

    private function pickType(mixed $wanted): string
    {
        return in_array($wanted, DeliveryQuote::types(), true) ? $wanted : DeliveryQuote::NORMAL;
    }

    /**
     * Fast delivery was tried for this address and does not reach it.
     */
    private function fastRefused(): bool
    {
        return $this->fastTried && $this->savedAddress && ! DeliveryQuote::for(DeliveryQuote::FAST, $this->savedAddress)->available();
    }

    /**
     * Each kind of delivery a customer can pick, priced and timed for an address.
     *
     * @param  array<string, mixed>  $address
     * @return array<string, DeliveryQuote>
     */
    private function quotes(array $address): array
    {
        $prep = $this->cart()->prepMinutes() + ShopStatus::extraMinutes();

        return collect(DeliveryQuote::types())->mapWithKeys(fn (string $type): array => [$type => DeliveryQuote::for($type, $address, $prep)])->all();
    }

    /**
     * delivery | pickup, or table | street when the guest came from a QR sales unit.
     */
    public function channel(): string
    {
        return TableSession::current()?->channel() ?? $this->method;
    }

    /**
     * @return array{subtotal: float, discount: float, fee: float|null, blocked: string|null, due: float, eta: string}
     */
    #[Computed]
    public function totals(): array
    {
        $cart = $this->cart();
        $channel = $this->channel();
        $subtotal = $cart->subtotal();
        $fee = 0.0;
        $blocked = null;
        $quote = null;
        $prep = $cart->prepMinutes() + ShopStatus::extraMinutes();

        if ($this->step === 1) {
            $fee = null;
        } elseif ($channel === 'delivery') {
            $quote = $this->savedAddress ? DeliveryQuote::for($this->deliveryType, $this->savedAddress, $prep) : null;
            $fee = $quote?->fee;
            $blocked = $quote?->problem;
        }

        // Platform: shipping and time show "—" on the cart step; prep time shows only when above 0
        $eta = match (true) {
            $this->step === 1 => '—',
            $channel === 'delivery' && ! $quote => __('checkout.eta_need_addr'),
            $channel === 'delivery' => $quote->arrival() ?? ($quote->available() ? __('checkout.eta_shop') : '—'),
            default => $prep ? $prep.' '.__('shop.min') : '—',
        };

        $customer = $this->loyalty && $this->reward !== '' ? CustomerSession::current() : null;
        $points = filter_var($this->points, FILTER_VALIDATE_INT);
        $offer = $customer ? Loyalty::offer($customer, $subtotal, $this->reward, $points === false ? null : $points) : null;
        $discount = $offer['discount'] ?? 0.0;

        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'gift' => $offer['gift'] ?? null,
            'points_used' => $offer['points'] ?? 0,
            'points_left' => $offer ? $this->loyalty['balance'] - $offer['points'] : null,
            'fee' => $fee,
            'blocked' => $blocked,
            'due' => Money::round($subtotal - $discount + ($fee ?? 0)),
            'eta' => $eta,
        ];
    }

    /**
     * The customer's points for this basket, or null while points are off or nobody is signed in.
     *
     * @return array<string, mixed>|null as Loyalty::offers gives them
     */
    #[Computed]
    public function loyalty(): ?array
    {
        $customer = $this->step === 2 && Loyalty::isOn() ? CustomerSession::current() : null;

        return $customer ? Loyalty::offers($customer, $this->cart()->subtotal()) : null;
    }

    /**
     * Payment methods a customer can pick. There is no online card payment (BRIEF 8.32).
     *
     * @return list<string>
     */
    public function paymentOptions(): array
    {
        return collect(PaymentMethod::cases())
            ->filter(fn (PaymentMethod $method): bool => $method->isEnabled())
            ->map(fn (PaymentMethod $method): string => $method->value)
            ->values()
            ->all();
    }

    /**
     * The kind of delivery the customer picked, for the address being entered: to the pin on the map, or at the demo
     * slider's distance while there is no Google key.
     */
    public function draftQuote(): DeliveryQuote
    {
        $address = DrivingDistance::isOn() ? ($this->point ?? []) : ['km' => (float) ($this->address['km'] ?? 0)];

        return DeliveryQuote::for($this->deliveryType, $address, $this->cart()->prepMinutes() + ShopStatus::extraMinutes());
    }

    public function render(): View
    {
        return view('livewire.checkout', [
            'cart' => $this->cart(),
            'channel' => $this->channel(),
            'methods' => $this->methods(),
            'unit' => TableSession::current(),
            'quotes' => $this->savedAddress ? $this->quotes($this->savedAddress) : [],
            'types' => DeliveryQuote::types(),
            'fastRefused' => $this->fastRefused(),
            'mapOn' => DrivingDistance::isOn(),
            'receiving' => ShopStatus::acceptsOrders(),
            'busyMinutes' => ShopStatus::extraMinutes(),
        ])->extends('layouts.shop', ['title' => __('checkout.title'), 'page' => 'checkout'])->section('content');
    }

    private function cart(): Cart
    {
        return app(Cart::class);
    }

    private function cartChanged(): void
    {
        unset($this->totals, $this->loyalty);
        $this->dispatch('cart-updated', state: $this->cart()->state());

        if ($this->cart()->isEmpty()) {
            $this->step = 1;
        }
    }

    /**
     * @return array<string, string>
     */
    private function addressAttributes(): array
    {
        return [
            'address.building' => __('checkout.building'),
            'address.street' => __('checkout.street'),
            'address.apartment' => __('checkout.apartment'),
            'address.floor' => __('checkout.floor'),
            'address.directions' => __('checkout.directions'),
            'address.km' => __('checkout.demo_dist'),
        ];
    }
}
