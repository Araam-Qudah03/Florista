<?php

namespace Tests\Feature\Shop;

use App\Filament\Pages\Settings\DeliverySettings;
use App\Livewire\Checkout;
use App\Livewire\OrderTracker;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Shop\Cart;
use App\Shop\CustomerSession;
use App\Shop\DeliveryQuote;
use App\Shop\ShopSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Fast and normal delivery, picked by the customer (docs/BRIEF.md 8.44).
 */
class DeliveryTypesTest extends TestCase
{
    use RefreshDatabase;

    private const ADDRESS = ['building' => 'Rose Building', 'street' => 'Test Street', 'apartment' => '4', 'floor' => '2', 'directions' => ''];

    /** Inside Irbid and inside Mafraq */
    private const IRBID = ['lat' => 32.54, 'lng' => 35.85];

    private const MAFRAQ = ['lat' => 32.343, 'lng' => 36.21];

    private function checkout(float $km): Testable
    {
        session()->forget(['checkout.address', 'checkout.delivery_type', 'checkout.fast_tried']);
        app(Cart::class)->add(Product::factory()->create(['price' => 50, 'prep_time_min' => 0])->id, 1);
        CustomerSession::signIn('Test Guest', '0791234567');

        return Livewire::test(Checkout::class)->call('proceed')->set('address', ['km' => $km] + self::ADDRESS)->call('saveAddress');
    }

    public function test_the_customer_picks_fast_delivery_with_its_own_price_and_time(): void
    {
        ShopSettings::set('delivery.express.bands', [['from' => 0, 'to' => 5, 'fee' => 4.5], ['from' => 5, 'to' => 20, 'fee' => 6]]);

        $this->checkout(5)
            ->assertSet('deliveryType', 'normal')->assertSet('totals.fee', 3.0)
            ->set('deliveryType', 'fast')
            ->assertSet('totals.fee', 4.5)->assertSet('totals.eta', '30–45 دقيقة')->assertSet('totals.blocked', null)
            ->call('placeOrder')->assertHasNoErrors();

        $order = Order::first();
        $this->assertTrue($order->express);
        $this->assertSame('4.50', $order->delivery_fee);
        $this->assertSame([30, 45], [$order->delivery_from_minutes, $order->delivery_to_minutes]);
        $this->assertNull($order->delivery_due_to);
    }

    public function test_an_address_too_far_for_fast_delivery_gets_a_message_and_can_take_the_normal_one(): void
    {
        $page = $this->checkout(60)->set('deliveryType', 'fast')
            ->assertSee('التوصيل السريع غير متاح لموقعك. اختر التوصيل العادي.')->assertDontSee('20 كم')
            ->call('placeOrder')->assertHasErrors('savedAddress');
        $this->assertSame(0, Order::count());

        $page->set('deliveryType', 'normal')->assertSet('totals.fee', 5.0)
            // Refused once, it cannot be picked again for this address
            ->assertSee(__('checkout.fast_not_here'))->assertSeeHtml('value="fast" wire:model.live="deliveryType" disabled')
            ->set('deliveryType', 'fast')->assertSet('deliveryType', 'normal')
            ->call('placeOrder')->assertHasNoErrors();
        $this->assertFalse(Order::first()->express);

        // Another address starts again
        $this->checkout(4)->assertDontSee(__('checkout.fast_not_here'))->set('deliveryType', 'fast')->assertSet('totals.blocked', null);
    }

    public function test_fast_delivery_needs_the_shops_own_area_as_well_as_the_distance(): void
    {
        $this->assertTrue(DeliveryQuote::for('fast', ['km' => 20] + self::IRBID)->available());
        $this->assertFalse(DeliveryQuote::for('fast', ['km' => 20.01] + self::IRBID)->available());
        $this->assertFalse(DeliveryQuote::for('fast', ['km' => 5] + self::MAFRAQ)->available());
        $this->assertSame(5.0, DeliveryQuote::for('fast', ['km' => 10.5] + self::IRBID)->fee);
    }

    public function test_fast_delivery_turned_off_is_not_offered_or_accepted(): void
    {
        $page = $this->checkout(4)->set('deliveryType', 'fast');
        ShopSettings::set('delivery.express.enabled', false);

        $page->call('placeOrder')->assertHasErrors('savedAddress');
        $this->assertSame(0, Order::count());
        $this->checkout(4)->assertDontSee(__('checkout.fast'))->set('deliveryType', 'fast')->assertSet('deliveryType', 'normal');
        $this->get('/home')->assertOk()->assertDontSee(__('checkout.fast'));
    }

    public function test_the_default_preparation_time_is_added_unless_the_product_has_its_own(): void
    {
        ShopSettings::set('delivery.prep_minutes', 20);
        $this->checkout(4)->set('deliveryType', 'fast')->assertSet('totals.eta', 'من 50 د إلى 1 س 5 د')->call('placeOrder');
        $this->assertSame(20, Order::first()->prep_minutes);

        app(Cart::class)->add(Product::factory()->create(['prep_time_min' => 10])->id, 1);
        $this->assertSame(10, app(Cart::class)->prepMinutes());
    }

    public function test_a_price_shows_only_for_the_kind_the_customer_picked(): void
    {
        ShopSettings::set('delivery.express.bands', [['from' => 0, 'to' => 20, 'fee' => 4.75]]);
        app(Cart::class)->add(Product::factory()->create(['price' => 50])->id, 1);
        CustomerSession::signIn('Test Guest', '0791234567');

        // The demo slider starts with a place of its own; with the Google map there is none before the pin
        config(['shop.delivery.demo_distance' => false]);
        $page = Livewire::test(Checkout::class)->call('proceed')
            ->assertSee(__('checkout.delivery_l'))->assertDontSee('3.00')->assertDontSee('4.75');

        config(['shop.delivery.demo_distance' => true]);
        $page
            ->set('address', ['km' => 4] + self::ADDRESS)->call('saveAddress')
            ->assertSee('3.00')->assertDontSee('4.75')->assertSee(__('checkout.type_tap'))
            ->set('deliveryType', 'fast')->assertSee('4.75')->assertDontSee('3.00');
    }

    public function test_fast_delivery_outside_every_area_does_not_point_to_the_normal_one(): void
    {
        $this->assertSame(__('checkout.out_range'), DeliveryQuote::for('fast', ['km' => 151])->problem);
    }

    public function test_a_normal_delivery_has_no_day_until_the_shop_sets_one(): void
    {
        $this->travelTo('2027-01-12 10:00');
        $this->checkout(40)->assertSet('totals.eta', __('checkout.eta_shop'))->assertSee(__('checkout.normal_when'))->assertDontSee('اليوم')
            ->call('placeOrder')->assertHasNoErrors();
        $order = Order::first();
        $url = "/api/v1/orders/{$order->reference}";
        Livewire::test(OrderTracker::class, ['order' => $order])->assertSee(__('orders.arrival_shop'));

        Sanctum::actingAs(User::factory()->owner()->create());
        $this->withHeader('Accept-Language', 'ar');
        $this->postJson("$url/accept", ['arrival_date' => '2027-01-11'])->assertUnprocessable();
        // An older app sends minutes, or nothing: the day is still the shop's to set
        $this->postJson("$url/accept", ['arrival_minutes' => 30])->assertOk()
            ->assertJsonPath('data.delivery.label', null)->assertJsonPath('data.delivery.set_by_shop', false);
        $this->putJson("$url/arrival", ['minutes' => 30])->assertConflict();
        $this->putJson("$url/arrival", [])->assertUnprocessable();

        $label = 'الخميس 14 يناير 2027';
        $this->putJson("$url/arrival", ['date' => '2027-01-14'])->assertOk()->assertJsonPath('data.delivery.label', $label);
        foreach (['processing', 'ready', 'on_the_way'] as $status) {
            $this->postJson("$url/status", ['status' => $status])->assertOk()->assertJsonPath('data.delivery.label', $label);
        }
        Livewire::test(OrderTracker::class, ['order' => $order->fresh()])->assertSee($label)->assertDontSee(__('orders.arrival_shop'));

        $this->travelTo('2027-01-14 20:00');
        $this->assertSame('اليوم', $order->fresh()->arrivalLabel('ar'));
        $this->assertFalse($order->fresh()->isLate());
        $this->travelTo('2027-01-15 08:00');
        $this->assertTrue($order->fresh()->isLate());
    }

    public function test_the_day_is_set_while_accepting(): void
    {
        $this->travelTo('2027-01-12 10:00');
        $this->checkout(40)->call('placeOrder');
        Sanctum::actingAs(User::factory()->owner()->create());

        $this->withHeader('Accept-Language', 'ar')->postJson('/api/v1/orders/'.Order::first()->reference.'/accept', ['arrival_date' => '2027-01-12'])
            ->assertOk()->assertJsonPath('data.delivery.label', 'اليوم')->assertJsonPath('data.delivery.set_by_shop', true);
    }

    public function test_the_owner_sets_the_prices_and_preparation(): void
    {
        $page = Livewire::actingAs(User::factory()->owner()->create())->test(DeliverySettings::class);

        $page->set('data.delivery.prep_minutes', 25)
            ->set('data.delivery.express.bands', [['from' => 0, 'to' => 5, 'fee' => 2]])
            ->call('save')->assertHasErrors('data.delivery.express.bands')
            ->set('data.delivery.express.bands', [['from' => 5, 'to' => 20, 'fee' => 4], ['from' => 0, 'to' => 5, 'fee' => 2]])
            ->call('save')->assertHasNoErrors();

        $this->assertSame(25, ShopSettings::get('delivery.prep_minutes'));
        $this->assertSame(2.0, DeliveryQuote::for('fast', ['km' => 5])->fee);
    }
}
