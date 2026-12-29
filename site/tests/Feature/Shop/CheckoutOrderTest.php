<?php

namespace Tests\Feature\Shop;

use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Livewire\Checkout;
use App\Models\Customer;
use App\Models\OptionGroup;
use App\Models\OptionValue;
use App\Models\Order;
use App\Models\Product;
use App\Models\SalesUnit;
use App\Shop\Cart;
use App\Shop\ShopStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Checkout: every channel rule of the platform is checked, then "Confirm and pay" saves the order as Pending with
 * snapshot lines and opens its success page.
 */
class CheckoutOrderTest extends TestCase
{
    use RefreshDatabase;

    private const ADDRESS = ['building' => 'Rose Building', 'street' => 'University Street', 'apartment' => '4', 'floor' => '2', 'directions' => 'Next to the pharmacy', 'km' => 8];

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->product = Product::factory()->create(['price' => 25, 'name_ar' => 'باقة ورد تجريبية']);
        app(Cart::class)->add($this->product->id, 2);
    }

    public function test_the_checkout_page_shows_the_cart(): void
    {
        $this->get('/checkout')->assertOk()->assertSeeLivewire(Checkout::class)->assertSee('50.00 د.أ');
    }

    public function test_shipping_and_time_show_a_dash_on_the_cart_step(): void
    {
        Livewire::test(Checkout::class)
            ->assertSet('step', 1)
            ->assertSet('totals.fee', null)
            ->assertSet('totals.eta', '—');
    }

    public function test_signing_in_creates_the_customer_once(): void
    {
        Livewire::test(Checkout::class)
            ->call('proceed')
            ->assertSet('signInOpen', true)
            ->assertSet('step', 1)
            ->set('name', 'Test Guest')
            ->set('phone', '079123')
            ->call('signIn')
            ->assertHasErrors('phone')
            ->set('phone', '0791234567')
            ->call('signIn')
            ->assertHasNoErrors()
            ->assertSet('step', 2)
            // The open page needs the renewed token, or its next call is refused
            ->assertDispatched('csrf-renewed', token: csrf_token());

        $this->assertDatabaseHas(Customer::class, ['phone' => '0791234567', 'name' => 'Test Guest']);

        Livewire::test(Checkout::class)->set('name', 'Test G.')->set('phone', '0791234567')->call('signIn');
        $this->assertSame(1, Customer::count());
        $this->assertSame('Test G.', Customer::first()->name);
    }

    public function test_delivery_saves_the_address_and_its_band_fee(): void
    {
        $this->signedIn()
            ->call('placeOrder')
            ->assertHasErrors('savedAddress')
            ->assertSet('addressOpen', true)
            ->set('address', self::ADDRESS)
            ->assertSee(__('checkout.eta'))->assertDontSee(__('admin.fast'))
            ->call('saveAddress')
            ->assertSet('totals.fee', 3.0)
            ->assertSet('totals.due', 53.0)
            ->assertDontSee(__('admin.fast'))
            ->set('notes', 'Ring twice')
            ->call('placeOrder')
            ->assertHasNoErrors()
            ->assertRedirect(route('orders.show', Order::first()));

        $order = $this->assertOrderSaved(OrderChannel::Delivery);
        $this->assertSame('delivery', $order->delivery_method);
        $this->assertEquals(['building' => 'Rose Building', 'street' => 'University Street', 'apartment' => '4', 'floor' => '2', 'directions' => 'Next to the pharmacy'], $order->address);
        $this->assertSame('8.00', $order->distance_km);
        $this->assertSame('3.00', $order->delivery_fee);
        $this->assertSame('53.00', $order->total);
        $this->assertSame('Ring twice', $order->notes);
        $this->assertSame(1001, $order->number);
    }

    public function test_delivery_shows_the_owners_prices_and_times_before_the_address(): void
    {
        $this->signedIn()->assertSee(__('checkout.list_h'))->assertSee('5.00')
            ->set('method', 'pickup')->assertDontSee(__('checkout.list_h'));
    }

    public function test_an_address_past_150_km_is_blocked(): void
    {
        $this->signedIn()
            ->set('address', ['km' => 151] + self::ADDRESS)
            ->call('saveAddress')
            ->assertSet('totals.blocked', true)
            ->call('placeOrder')
            ->assertHasErrors('savedAddress')
            ->assertSet('step', 2);

        $this->assertSame(0, Order::count());
    }

    public function test_pickup_has_no_fee(): void
    {
        session(['checkout.method' => 'pickup']);

        $this->signedIn()
            ->assertSet('totals.fee', 0.0)
            ->assertSet('totals.due', 50.0)
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = $this->assertOrderSaved(OrderChannel::Pickup);
        $this->assertSame('pickup', $order->delivery_method);
        $this->assertSame('0.00', $order->delivery_fee);
        $this->assertNull($order->address);
        $this->assertSame(PaymentMethod::Cash, $order->payment_method);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);
    }

    public function test_each_line_is_saved_as_a_snapshot_with_its_options_and_note(): void
    {
        session(['checkout.method' => 'pickup']);
        $group = OptionGroup::factory()->for($this->product)->create(['name_ar' => 'التغليف', 'name_en' => 'Wrapping']);
        $value = OptionValue::factory()->for($group, 'group')->create(['name_ar' => 'ورق مخملي', 'name_en' => 'Velvet paper', 'price' => 2]);
        app(Cart::class)->add($this->product->id, 1, [$value->id], 'Happy birthday');

        $this->signedIn()->call('placeOrder')->assertHasNoErrors();

        $order = Order::with('lines')->sole();
        $this->assertSame('77.00', $order->subtotal);
        $line = $order->lines->firstWhere('note', 'Happy birthday');
        $this->assertSame('باقة ورد تجريبية', $line->name_ar);
        $this->assertSame('27.00', $line->unit_price);
        $this->assertSame('27.00', $line->total);
        $this->assertEquals([['group_ar' => 'التغليف', 'group_en' => 'Wrapping', 'name_ar' => 'ورق مخملي', 'name_en' => 'Velvet paper', 'price' => 2]], $line->options);

        // Changing the product later does not change the saved order
        $this->product->update(['name_ar' => 'اسم جديد', 'price' => 99]);
        $this->assertSame('باقة ورد تجريبية', $line->fresh()->name_ar);
        $this->assertSame('27.00', $line->fresh()->unit_price);
    }

    public function test_order_numbers_follow_on_from_1001(): void
    {
        session(['checkout.method' => 'pickup']);
        $this->signedIn()->call('placeOrder');
        app(Cart::class)->add($this->product->id, 1);
        $this->signedIn()->call('placeOrder');

        $this->assertSame([1001, 1002], Order::orderBy('id')->pluck('number')->all());
        $this->assertSame(2, Order::distinct()->count('reference'));
        $this->assertMatchesRegularExpression('/^[a-z0-9]{10}$/', Order::first()->reference);
    }

    public function test_no_order_is_taken_while_receiving_is_off(): void
    {
        session(['checkout.method' => 'pickup']);
        ShopStatus::change(ShopStatus::PAUSED, null, null, null, 'test');

        $this->get('/menu')->assertSee('المحل لا يستقبل طلبات الآن');
        $this->signedIn()->assertSee('المحل لا يستقبل طلبات الآن')->call('placeOrder')->assertHasErrors('closed');

        $this->assertSame(0, Order::count());
        $this->assertSame(2, app(Cart::class)->count());
    }

    public function test_a_table_order_is_pickup_plus_the_table_and_its_sales_unit(): void
    {
        SalesUnit::factory()->shopTable()->create(['number' => 7]);

        $this->get('/?table=table-7&source=qr')->assertRedirect('/home?source=qr&table=table-7');
        $this->get('/home?table=table-7&source=qr')->assertOk()->assertSee('id="tableBar"', false)->assertSee('طاولة 7');

        $checkout = $this->signedIn();
        $this->assertSame('table', $checkout->instance()->channel());
        $checkout->assertSet('totals.fee', 0.0)->call('placeOrder')->assertHasNoErrors();

        $order = $this->assertOrderSaved(OrderChannel::Table);
        $this->assertSame('pickup', $order->delivery_method);
        $this->assertSame(SalesUnit::first()->id, $order->sales_unit_id);
        $this->assertSame('table-7', $order->sales_unit_name);
        $this->assertSame('table-7', $order->table_code);
    }

    public function test_table_codes_match_without_case_spaces_or_dashes(): void
    {
        SalesUnit::factory()->shopTable()->create(['number' => 7]);

        foreach (['TABLE-7', 'table 7', 'Table7', 'table_7'] as $code) {
            session()->flush();
            $this->get('/menu?'.http_build_query(['table' => $code, 'source' => 'qr']))->assertSee('id="tableBar"', false);
        }

        session(['customer_id' => Customer::factory()->create()->id]);
        Livewire::test(Checkout::class)->call('proceed')->call('placeOrder')->assertHasNoErrors();
        $this->assertSame('table_7', Order::sole()->table_code);
    }

    public function test_an_unknown_table_starts_no_session(): void
    {
        $this->get('/menu?table=table-99&source=qr')->assertOk()->assertDontSee('id="tableBar"', false);

        $this->assertSame('delivery', $this->signedIn()->instance()->channel());
    }

    public function test_the_table_session_ends_after_30_minutes(): void
    {
        SalesUnit::factory()->shopTable()->create(['number' => 3]);
        $this->get('/menu?table=table-3&source=qr');

        $this->travel(31)->minutes();

        $this->assertSame('delivery', $this->signedIn()->instance()->channel());
    }

    public function test_a_street_unit_saves_the_car_details(): void
    {
        SalesUnit::factory()->street()->create(['number' => 2]);
        $this->get('/menu?table=street-2&source=qr');

        $this->signedIn()
            ->call('placeOrder')
            ->assertHasErrors(['carType', 'carColor'])
            ->set('carType', 'Kia Sportage')
            ->set('carColor', 'White')
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = $this->assertOrderSaved(OrderChannel::Street);
        $this->assertSame('Kia Sportage', $order->car_type);
        $this->assertSame('White', $order->car_color);
        $this->assertSame('street-2', $order->table_code);
    }

    public function test_cliq_needs_a_receipt_kept_in_private_storage(): void
    {
        Storage::fake('local');
        session(['checkout.method' => 'pickup']);

        $this->signedIn()
            ->set('payment', 'cliq')
            ->call('placeOrder')
            ->assertHasErrors('receipt')
            ->set('receipt', UploadedFile::fake()->image('receipt.jpg'))
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = $this->assertOrderSaved(OrderChannel::Pickup);
        $this->assertSame(PaymentMethod::Cliq, $order->payment_method);
        $this->assertSame(PaymentStatus::AwaitingReview, $order->payment_status);
        $this->assertStringStartsWith('receipts/', $order->receipt_path);
        Storage::disk('local')->assertExists($order->receipt_path);
    }

    public function test_only_the_shops_payment_methods_can_be_chosen(): void
    {
        session(['checkout.method' => 'pickup']);

        // Cash and CliQ are on; Visa on delivery is off, and there is no online card payment
        $this->assertSame(['cash', 'cliq'], Livewire::test(Checkout::class)->instance()->paymentOptions());

        foreach (['visa', 'card'] as $method) {
            $this->signedIn()->set('payment', $method)->call('placeOrder')->assertHasErrors('payment')->assertSet('step', 2);
        }

        $this->assertSame(0, Order::count());
    }

    public function test_every_coupon_is_refused(): void
    {
        $this->signedIn()->set('coupon', 'ROSES10')->call('applyCoupon')->assertHasErrors('coupon');
    }

    public function test_an_empty_cart_goes_back_to_the_cart_step(): void
    {
        $checkout = $this->signedIn();
        app(Cart::class)->clear();

        $checkout->call('placeOrder')->assertSet('step', 1);

        $this->assertSame(0, Order::count());
    }

    private function signedIn(): Testable
    {
        $customer = Customer::firstOrCreate(['phone' => '0791234567'], ['name' => 'Test Guest']);
        session(['customer_id' => $customer->id]);

        return Livewire::test(Checkout::class)->call('proceed')->assertSet('step', 2);
    }

    /**
     * One Pending order for the signed-in customer with its first history entry, the cart emptied and the success
     * page remembered for this visitor.
     */
    private function assertOrderSaved(OrderChannel $channel): Order
    {
        $order = Order::with(['lines', 'statusChanges'])->sole();

        $this->assertSame($channel, $order->channel);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame('0791234567', $order->customer_phone);
        $this->assertSame('Test Guest', $order->customer_name);
        $this->assertSame(2, (int) $order->lines->sum('qty'));
        $this->assertSame([null, OrderStatus::Pending], [$order->statusChanges->first()->from_status, $order->statusChanges->first()->to_status]);
        $this->assertSame(0, app(Cart::class)->count());
        $this->assertSame($order->reference, session('order_placed'));

        return $order;
    }
}
