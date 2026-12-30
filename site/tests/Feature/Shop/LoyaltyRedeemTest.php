<?php

namespace Tests\Feature\Shop;

use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Livewire\Checkout;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Shop\Cart;
use App\Shop\CustomerSession;
use App\Shop\Loyalty;
use App\Shop\Money;
use App\Shop\PlaceOrder;
use App\Shop\SalesReport;
use App\Shop\ShopSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Paying with points: a value for every point, discounts at a number of points, and gifts. The basket is 50 JOD.
 */
class LoyaltyRedeemTest extends TestCase
{
    use RefreshDatabase;

    private Customer $customer;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->owner()->create();
        $this->customer = CustomerSession::signIn('Test Guest', '0791234567');
        app(Cart::class)->add(Product::factory()->create(['price' => 25])->id, 2);
        ShopSettings::setMany(['loyalty.enabled' => true, 'loyalty.points_per_jod' => 1]);
    }

    public function test_it_is_off_until_the_owner_turns_it_on(): void
    {
        $this->value(['loyalty.redeem' => false]);
        $this->give(100);

        $this->checkout()->assertDontSee(__('loyalty.use'))->set('reward', 'points')->set('points', 20)
            ->assertSet('totals.discount', 0.0)->call('placeOrder')->assertHasErrors('reward');
        $this->assertSame(100, Loyalty::balance($this->customer));
    }

    public function test_every_point_has_a_value_and_all_or_some_can_be_used(): void
    {
        $this->value();
        $this->give(30);

        // The button takes all of them; then the customer chooses 20: 10 JOD
        $this->checkout()->assertSee(__('loyalty.use'))->assertSet('totals.discount', 0.0)
            ->call('togglePoints')->assertSet('points', 30)->assertSet('totals.discount', 15.0)
            ->set('points', '20')->assertSet('totals.discount', 10.0)->assertSet('totals.points_left', 10)->assertSet('totals.due', 40.0)
            ->call('placeOrder')->assertHasNoErrors();

        $order = Order::sole();
        $this->assertSame([20, 10, '10.00', '40.00'], [$order->points_used, $order->points_left, $order->discount, $order->total]);
        $this->assertSame(['value', 1, 0.5], [$order->points_rule['way'], $order->points_rule['points'], (float) $order->points_rule['jod']]);
        $this->assertSame(10, Loyalty::balance($this->customer));

        // A later change of the value leaves the order alone
        ShopSettings::set('loyalty.value_jod', 5);
        $this->assertSame('10.00', $order->fresh()->discount);
        $this->get(route('orders.show', $order))->assertOk()->assertSee($order->pointsLabel())->assertSee(__('loyalty.balance_after', ['n' => 10]));
        $this->actingAs($this->owner)->get(route('ops.print', $order))->assertOk()->assertSee($order->pointsLabel('ar'));
    }

    public function test_keeping_the_points_after_opening_them_uses_nothing(): void
    {
        $this->value();
        $this->give(30);

        $this->checkout()->call('togglePoints')->call('togglePoints')->assertSet('totals.discount', 0.0)->call('placeOrder')->assertHasNoErrors();
        $this->assertSame([0, null, null], [Order::sole()->points_used, Order::sole()->points_rule, Order::sole()->points_left]);
        $this->assertSame(30, Loyalty::balance($this->customer));
    }

    public function test_the_discount_never_passes_the_products_and_the_rest_stays(): void
    {
        $this->value();
        $this->give(500);

        $this->checkout()->call('togglePoints')->assertSet('points', 100)->assertSet('totals.due', 0.0)->call('placeOrder')->assertHasNoErrors();
        $this->assertSame(['0.00', 400], [Order::sole()->total, Loyalty::balance($this->customer)]);
    }

    public function test_the_limits_and_whole_units_hold(): void
    {
        $this->value(['loyalty.value_points' => 3, 'loyalty.value_jod' => 0.1, 'loyalty.min_points' => 10, 'loyalty.max_percent' => 1]);

        // 10 is rounded up to whole threes: 12
        $this->give(11);
        $this->assertFalse(Loyalty::offers($this->customer, 50)['value']['ok']);
        $this->give(100);
        // 1% of 50 JOD = 0.50 = 15 points
        $this->assertSame(['unit' => 3, 'min' => 12, 'max' => 15, 'missing' => 0, 'ok' => true], Loyalty::offers($this->customer, 50)['value']);
        $this->assertSame(0.4, Loyalty::offer($this->customer, 50, Loyalty::POINTS, 12)['discount']);
        foreach ([null, -3, 0, 9, 13, 18] as $points) {
            $this->assertNull(Loyalty::offer($this->customer, 50, Loyalty::POINTS, $points));
        }
    }

    public function test_the_customers_page_cannot_choose_its_own_numbers(): void
    {
        $this->value();
        $this->give(20);

        foreach (['21', '-5', '1.5', 'abc', ''] as $points) {
            $this->checkout()->call('togglePoints')->set('points', $points)->assertSet('totals.discount', 0.0)->call('placeOrder')->assertHasErrors('reward');
        }
        $this->assertSame([0, 20], [Order::count(), Loyalty::balance($this->customer)]);
    }

    public function test_the_same_points_do_not_pay_twice(): void
    {
        $this->value();
        $this->give(20);
        $product = Product::first()->id;
        $locks = 0;
        DB::listen(function ($query) use (&$locks): void {
            $locks += (int) (str_contains($query->sql, 'customers') && str_contains($query->sql, 'for update'));
        });

        $place = fn () => app(PlaceOrder::class)->handle($this->customer, OrderChannel::Pickup, PaymentMethod::Cash, reward: 'points', pointsDiscount: 10.0, points: 20);
        $place();
        $this->assertSame(1, $locks, 'the customer is locked while the points are counted');
        app(Cart::class)->add($product, 2);

        try {
            $place();
            $this->fail('The points paid twice.');
        } catch (ValidationException) {
            $this->assertSame([1, 0], [Order::count(), Loyalty::balance($this->customer)]);
        }
    }

    public function test_a_percentage_stops_at_its_largest_discount(): void
    {
        ShopSettings::setMany(['loyalty.redeem' => true, 'loyalty.way' => 'steps', 'loyalty.rewards' => [
            ['id' => 'ten', 'title' => null, 'points' => 20, 'type' => 'percent', 'value' => 15, 'max' => 3],
        ]]);
        $this->give(20);

        $this->checkout()->call('togglePoints')->set('reward', 'ten')->assertSet('totals.discount', 3.0)->call('placeOrder')->assertHasNoErrors();
        $this->assertSame('steps', Order::sole()->points_rule['way']);
    }

    public function test_a_gift_is_a_line_on_the_order_and_changes_no_price(): void
    {
        ShopSettings::setMany(['loyalty.gifts_on' => true, 'loyalty.gifts' => [['id' => 'card', 'title' => 'Test card', 'points' => 15]]]);
        $this->give(20);

        $this->checkout()->call('togglePoints')->set('reward', 'card')->assertSet('totals.discount', 0.0)->assertSet('totals.points_left', 5)
            ->call('placeOrder')->assertHasNoErrors();

        $order = Order::sole();
        $this->assertSame([15, '50.00'], [$order->points_used, $order->total]);
        $this->assertStringContainsString('Test card', $order->lines()->whereNull('product_id')->sole()->name_ar);
        $this->assertCount(1, (new SalesReport)->topProducts(), 'gifts are not products sold');

        $order->moveTo(OrderStatus::Cancelled, $this->owner, 'Test');
        $this->assertSame(20, Loyalty::balance($this->customer));
    }

    public function test_the_orders_page_says_what_the_points_are_worth(): void
    {
        $this->value(['loyalty.min_points' => 10]);
        $this->give(4);
        $this->get('/orders')->assertOk()->assertSee(__('loyalty.next', ['n' => 6, 'reward' => __('loyalty.off', ['amount' => Money::format(5)])]));
        $this->give(16);
        $this->get('/orders')->assertOk()->assertSee(__('loyalty.now', ['n' => 20, 'reward' => __('loyalty.off', ['amount' => Money::format(10)])]));
    }

    public function test_the_shop_can_take_points_at_their_value(): void
    {
        $this->value();
        $this->give(20);
        Loyalty::redeemInShop($this->customer, Loyalty::POINTS, $this->owner, 15);
        $this->assertSame(5, Loyalty::balance($this->customer));

        $this->expectException(InvalidArgumentException::class);
        Loyalty::redeemInShop($this->customer, Loyalty::POINTS, $this->owner, 6);
    }

    public function test_reports_show_what_the_points_cost(): void
    {
        $this->value();
        $this->give(20);
        $this->checkout()->call('togglePoints')->call('placeOrder');

        $summary = (new SalesReport)->summary();
        $this->assertSame([10.0, 20, 40.0], [$summary['points_discounts'], $summary['points_used'], $summary['sales']]);
    }

    public function test_the_cost_for_every_100_jod(): void
    {
        $steps = [['points' => 100, 'type' => 'amount', 'value' => 5], ['points' => 50, 'type' => 'percent', 'value' => 15, 'max' => 2], ['points' => 10, 'type' => 'percent', 'value' => 15]];

        $this->assertSame([50.0], array_column(Loyalty::costs(['points_per_jod' => 1, 'way' => 'value', 'value_points' => 1, 'value_jod' => 0.5]), 'back'));
        $this->assertSame([15.0, 4.0, 5.0], array_column(Loyalty::costs(['points_per_jod' => 1, 'way' => 'steps', 'rewards' => $steps]), 'back'));
        $this->assertSame([5.0, 4.0, 5.0], array_column(Loyalty::costs(['points_per_jod' => 1, 'way' => 'steps', 'rewards' => $steps, 'max_percent' => 5]), 'back'));
        $this->assertSame([], Loyalty::costs(['points_per_jod' => '', 'way' => 'value', 'value_points' => '', 'value_jod' => null]));
    }

    /** @param array<string, mixed> $more */
    private function value(array $more = []): void
    {
        ShopSettings::setMany($more + ['loyalty.redeem' => true, 'loyalty.way' => 'value', 'loyalty.value_points' => 1, 'loyalty.value_jod' => 0.5]);
    }

    private function give(int $points): void
    {
        Loyalty::adjust($this->customer, $points, 'Test', $this->owner);
    }

    private function checkout(): Testable
    {
        return Livewire::test(Checkout::class)->call('proceed')->set('method', 'pickup');
    }
}
