<?php

namespace Tests\Feature\Shop;

use App\Livewire\Checkout;
use App\Models\Customer;
use App\Models\Product;
use App\Models\SalesUnit;
use App\Shop\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Step 5 checkout: "check, then review". Every channel rule of the platform is checked and the review screen shows
 * the order, but nothing is saved or sent (the orders step comes next).
 */
class CheckoutTest extends TestCase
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
            ->assertSet('step', 2);

        $this->assertDatabaseHas(Customer::class, ['phone' => '0791234567', 'name' => 'Test Guest']);

        Livewire::test(Checkout::class)->set('name', 'Test G.')->set('phone', '0791234567')->call('signIn');
        $this->assertSame(1, Customer::count());
        $this->assertSame('Test G.', Customer::first()->name);
    }

    public function test_delivery_needs_an_address_and_charges_its_band_fee(): void
    {
        $this->signedIn()
            ->call('placeOrder')
            ->assertHasErrors('savedAddress')
            ->assertSet('addressOpen', true)
            ->set('address', self::ADDRESS)
            ->call('saveAddress')
            ->assertSet('totals.fee', 3.0)
            ->assertSet('totals.due', 53.0)
            ->set('notes', 'Ring twice')
            ->call('placeOrder')
            ->assertHasNoErrors()
            ->assertSet('step', 3)
            ->assertSee('راجع طلبك')
            ->assertSee('Rose Building')
            ->assertSee('Ring twice')
            ->assertSee('53.00 د.أ');

        $this->assertNothingWasSaved();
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
    }

    public function test_pickup_has_no_fee(): void
    {
        session(['checkout.method' => 'pickup']);

        $this->signedIn()
            ->assertSet('totals.fee', 0.0)
            ->assertSet('totals.due', 50.0)
            ->call('placeOrder')
            ->assertHasNoErrors()
            ->assertSet('step', 3);

        $this->assertNothingWasSaved();
    }

    public function test_back_to_edit_returns_from_the_review(): void
    {
        session(['checkout.method' => 'pickup']);

        $this->signedIn()->call('placeOrder')->assertSet('step', 3)->call('backToEdit')->assertSet('step', 2);
    }

    public function test_a_table_qr_link_starts_a_table_session_without_a_fee(): void
    {
        SalesUnit::factory()->shopTable()->create(['number' => 7]);

        $this->get('/?table=table-7&source=qr')->assertRedirect('/home?source=qr&table=table-7');
        $this->get('/home?table=table-7&source=qr')->assertOk()->assertSee('id="tableBar"', false)->assertSee('طاولة 7');

        $checkout = $this->signedIn();
        $this->assertSame('table', $checkout->instance()->channel());
        $checkout->assertSet('totals.fee', 0.0)->call('placeOrder')->assertHasNoErrors()->assertSet('step', 3);

        $this->assertNothingWasSaved();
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

    public function test_a_street_unit_needs_the_car_details(): void
    {
        SalesUnit::factory()->street()->create(['number' => 2]);
        $this->get('/menu?table=street-2&source=qr');

        $this->signedIn()
            ->call('placeOrder')
            ->assertHasErrors(['carType', 'carColor'])
            ->set('carType', 'Kia Sportage')
            ->set('carColor', 'White')
            ->call('placeOrder')
            ->assertHasNoErrors()
            ->assertSet('step', 3)
            ->assertSee('Kia Sportage');
    }

    public function test_cliq_needs_a_receipt(): void
    {
        session(['checkout.method' => 'pickup']);

        $this->signedIn()
            ->set('payment', 'cliq')
            ->call('placeOrder')
            ->assertHasErrors('receipt')
            ->set('receipt', UploadedFile::fake()->image('receipt.jpg'))
            ->call('placeOrder')
            ->assertHasNoErrors()
            ->assertSet('step', 3);
    }

    public function test_only_the_shops_payment_methods_can_be_chosen(): void
    {
        session(['checkout.method' => 'pickup']);

        // Cash and CliQ are on; Visa on delivery is off and card has no gateway (source/admin-audit.md)
        $this->assertSame(['cash', 'cliq'], Livewire::test(Checkout::class)->instance()->paymentOptions());

        foreach (['visa', 'card'] as $method) {
            $this->signedIn()->set('payment', $method)->call('placeOrder')->assertHasErrors('payment')->assertSet('step', 2);
        }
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
    }

    private function signedIn(): Testable
    {
        $customer = Customer::firstOrCreate(['phone' => '0791234567'], ['name' => 'Test Guest']);
        session(['customer_id' => $customer->id]);

        return Livewire::test(Checkout::class)->call('proceed')->assertSet('step', 2);
    }

    /**
     * Step 5 stops before an order is saved: the cart stays and no orders table exists yet.
     */
    private function assertNothingWasSaved(): void
    {
        $this->assertSame(2, app(Cart::class)->count());
        $this->assertFalse(DB::getSchemaBuilder()->hasTable('orders'));
    }
}
