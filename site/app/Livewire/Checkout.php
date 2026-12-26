<?php

namespace App\Livewire;

use App\Enums\OrderChannel;
use App\Enums\PaymentMethod;
use App\Shop\Cart;
use App\Shop\CustomerSession;
use App\Shop\DeliveryPricing;
use App\Shop\Money;
use App\Shop\PlaceOrder;
use App\Shop\ShopStatus;
use App\Shop\TableSession;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Checkout, as on Baianati Platform's /checkout: step 1 cart and order summary, then sign-in, then step 2 with the
 * delivery method (fast delivery by distance band / pickup, or the table or car of a QR sales unit), address, car
 * details for street units, notes, coupon and payment.
 *
 * "Confirm and pay" runs every check the platform runs, saves the order as Pending (App\Shop\PlaceOrder) and opens its
 * success and tracking page. Sign-in is name and phone in local and test builds until the WhatsApp code arrives;
 * online card payment waits for a gateway.
 */
class Checkout extends Component
{
    use WithFileUploads;

    /** 1 = cart, 2 = confirm and pay */
    public int $step = 1;

    public string $method = 'delivery';

    /** @var array{building: string, street: string, apartment: string, floor: string, directions: string, km: float|int|string} */
    public array $address = ['building' => '', 'street' => '', 'apartment' => '', 'floor' => '', 'directions' => '', 'km' => 4];

    /** @var array{building: string, street: string, apartment: string, floor: string, directions: string, km: float}|null */
    public ?array $savedAddress = null;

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

    /** @var TemporaryUploadedFile|null */
    public $receipt = null;

    public function mount(): void
    {
        $this->method = $this->pickMethod(session('checkout.method'));
        $customer = CustomerSession::current();
        $this->customer = $customer ? ['name' => $customer->name, 'phone' => $customer->phone] : null;
        $this->savedAddress = session('checkout.address');

        if ($this->savedAddress) {
            $this->address = $this->savedAddress;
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

    public function updatedPayment(): void
    {
        $this->resetValidation(['payment', 'receipt']);
    }

    /* ---------- address ---------- */

    public function openAddress(): void
    {
        $this->resetValidation();
        $this->addressOpen = true;
    }

    public function saveAddress(): void
    {
        $data = $this->validate([
            'address.building' => ['required', 'string', 'max:120'],
            'address.street' => ['required', 'string', 'max:120'],
            'address.apartment' => ['required', 'string', 'max:40'],
            'address.floor' => ['required', 'string', 'max:40'],
            'address.directions' => ['nullable', 'string', 'max:300'],
            'address.km' => ['required', 'numeric', 'min:0', 'max:1000'],
        ], [], $this->addressAttributes())['address'];

        $data['km'] = (float) $data['km'];
        $data['directions'] = (string) ($data['directions'] ?? '');
        $this->savedAddress = $data;
        session(['checkout.address' => $data]);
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
            if (! app(DeliveryPricing::class)->isDeliverable((float) $this->savedAddress['km'])) {
                throw ValidationException::withMessages(['savedAddress' => __('checkout.out_range')]);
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
            'payment.in' => __('checkout.card_off'),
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

    /**
     * delivery | pickup, or table | street when the guest came from a QR sales unit.
     */
    public function channel(): string
    {
        return TableSession::current()?->channel() ?? $this->method;
    }

    /**
     * @return array{subtotal: float, fee: float|null, blocked: bool, due: float, eta: string}
     */
    #[Computed]
    public function totals(): array
    {
        $cart = $this->cart();
        $channel = $this->channel();
        $subtotal = $cart->subtotal();
        $fee = 0.0;
        $blocked = false;

        if ($this->step === 1) {
            $fee = null;
        } elseif ($channel === 'delivery') {
            $fee = $this->savedAddress ? app(DeliveryPricing::class)->feeFor((float) $this->savedAddress['km']) : null;
            $blocked = $this->savedAddress && $fee === null;
        }

        // Platform: shipping and time show "—" on the cart step; prep time shows only when above 0 (0 for every item today)
        $prep = $cart->prepMinutes() + ShopStatus::extraMinutes();
        $eta = match (true) {
            $this->step === 1 => '—',
            $channel === 'delivery' && ! $this->savedAddress => __('checkout.eta_need_addr'),
            $channel === 'delivery' => $prep ? __('checkout.eta_drive_prep', ['p' => $prep]) : __('checkout.eta_drive'),
            default => $prep ? $prep.' '.__('shop.min') : '—',
        };

        return [
            'subtotal' => $subtotal,
            'fee' => $fee,
            'blocked' => $blocked,
            'due' => Money::round($subtotal + ($fee ?? 0)),
            'eta' => $eta,
        ];
    }

    /**
     * Payment methods a customer can pick. Card is ON in the shop settings but has no gateway, so it shows as
     * "not available" and cannot be chosen (source/admin-audit.md).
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
     * The fee for the distance shown in the address sheet (demo distance until the Google key is set).
     */
    public function draftFee(): ?float
    {
        return app(DeliveryPricing::class)->feeFor((float) ($this->address['km'] ?? 0));
    }

    public function render(): View
    {
        return view('livewire.checkout', [
            'cart' => $this->cart(),
            'channel' => $this->channel(),
            'methods' => $this->methods(),
            'unit' => TableSession::current(),
            'pricing' => app(DeliveryPricing::class),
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
        unset($this->totals);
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
