<?php

namespace Tests\Feature\Shop;

use App\Enums\OrderStatus;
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
        session()->forget(['checkout.address', 'checkout.delivery_type']);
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
        $page = $this->checkout(20.5)->set('deliveryType', 'fast')
            ->assertSee('التوصيل السريع غير متاح لعنوانك. هو داخل إربد، وحتى 20 كم من المحل فقط.')
            ->call('placeOrder')->assertHasErrors('savedAddress');
        $this->assertSame(0, Order::count());

        $page->set('deliveryType', 'normal')->assertSet('totals.fee', 5.0)->call('placeOrder')->assertHasNoErrors();
        $this->assertFalse(Order::first()->express);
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
        $this->checkout(4)->assertDontSee(__('checkout.fast_where'))->set('deliveryType', 'fast')->assertSet('deliveryType', 'normal');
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

    public function test_an_area_with_days_and_hours_tells_the_next_ones(): void
    {
        $this->hours([1, 4]);

        // Monday 11 January 2027, before, near the end of and after the hours, then the day after
        foreach ([
            '2027-01-11 10:00' => 'بين 4:00 م و 8:00 م',
            '2027-01-11 17:00' => 'بين 6:55 م و 8:00 م',
            '2027-01-11 19:00' => 'الخميس 14 يناير 2027، بين 4:00 م و 8:00 م',
            '2027-01-15 09:00' => 'الاثنين 18 يناير 2027، بين 4:00 م و 8:00 م',
        ] as $now => $label) {
            $this->travelTo($now);
            $quote = DeliveryQuote::for('normal', ['km' => 48] + self::MAFRAQ);
            $this->assertSame([3.0, $label], [$quote->fee, $quote->arrival('ar')]);
        }

        $this->get('/home')->assertSee('الاثنين، الخميس، من 4:00 م إلى 8:00 م');
    }

    public function test_an_order_keeps_the_hours_of_its_area_until_the_driver_leaves(): void
    {
        $this->travelTo('2027-01-12 10:00');
        ShopSettings::set('delivery.bands', [['from' => 0, 'to' => 150, 'fee' => 5, 'days' => [4], 'time_from' => '16:00', 'time_to' => '20:00']]);
        $label = 'الخميس 14 يناير 2027، بين 4:00 م و 8:00 م';
        $this->checkout(40)->assertSet('totals.eta', $label)->call('placeOrder')->assertHasNoErrors();
        $order = Order::first();

        Livewire::test(OrderTracker::class, ['order' => $order])->assertSee($label)->assertDontSee(__('orders.arrival_wait'));

        // An older app still sends the minutes it asked for
        Sanctum::actingAs(User::factory()->owner()->create());
        $this->withHeader('Accept-Language', 'ar')->postJson("/api/v1/orders/{$order->reference}/accept", ['arrival_minutes' => 30])
            ->assertOk()->assertJsonPath('data.delivery.label', $label)->assertJsonPath('data.delivery.set_by_shop', false);

        $this->travelTo('2027-01-14 16:00');
        foreach ([OrderStatus::Processing, OrderStatus::Ready, OrderStatus::OnTheWay] as $status) {
            $order->refresh()->moveTo($status);
        }
        $this->assertSame('بين 5:00 م و 5:10 م', $order->fresh()->arrivalLabel('ar'));
    }

    public function test_the_owner_sets_the_days_hours_prices_and_preparation(): void
    {
        $page = Livewire::actingAs(User::factory()->owner()->create())->test(DeliverySettings::class);
        $zone = array_key_first($page->get('data.delivery.zones'));

        $page->set("data.delivery.zones.$zone.days", ['4', '1'])->call('save')->assertHasErrors('data.delivery.zones')
            ->set("data.delivery.zones.$zone.time_from", '16:00')->set("data.delivery.zones.$zone.time_to", '15:00')
            ->call('save')->assertHasErrors('data.delivery.zones')
            ->set("data.delivery.zones.$zone.time_to", '20:00')
            ->set('data.delivery.prep_minutes', 25)
            ->set('data.delivery.express.bands', [['from' => 0, 'to' => 5, 'fee' => 2]])
            ->call('save')->assertHasErrors('data.delivery.express.bands')
            ->set('data.delivery.express.bands', [['from' => 5, 'to' => 20, 'fee' => 4], ['from' => 0, 'to' => 5, 'fee' => 2]])
            ->call('save')->assertHasNoErrors();

        $saved = ShopSettings::get('delivery.zones')[0];
        $this->assertSame([[1, 4], '16:00', '20:00'], [$saved['days'], $saved['time_from'], $saved['time_to']]);
        $this->assertSame(25, ShopSettings::get('delivery.prep_minutes'));
        $this->assertSame(2.0, DeliveryQuote::for('fast', ['km' => 5])->fee);
        $this->assertArrayNotHasKey('days', ShopSettings::get('delivery.bands')[0]);
    }

    /** @param list<int> $days */
    private function hours(array $days): void
    {
        ShopSettings::set('delivery.zones', [[...config('shop.delivery.zones')[0], 'days' => $days, 'time_from' => '16:00', 'time_to' => '20:00']]);
    }
}
