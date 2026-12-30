<?php

namespace Tests\Feature\Shop;

use App\Enums\LoyaltyEntryType;
use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Livewire\Checkout;
use App\Models\Customer;
use App\Models\LoyaltyEntry;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Shop\Cart;
use App\Shop\CustomerSession;
use App\Shop\Loyalty;
use App\Shop\PlaceOrder;
use App\Shop\ShopSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class LoyaltyTest extends TestCase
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
    }

    public function test_nothing_happens_until_the_owner_sets_it_up(): void
    {
        $this->assertFalse(Loyalty::isOn());
        ShopSettings::set('loyalty.enabled', true);
        $this->assertFalse(Loyalty::isOn(), 'on without values is still off');

        $this->checkout()->assertDontSee(__('loyalty.title'));
        $this->get('/orders')->assertOk()->assertDontSee(__('loyalty.title'));
        $this->complete($this->place());
        $this->assertSame(0, LoyaltyEntry::count());
    }

    public function test_a_completed_order_earns_on_its_products_only(): void
    {
        $this->rules();
        $order = Order::factory()->delivery(4, 2)->create(['customer_id' => $this->customer->id, 'subtotal' => 25.90]);

        $order->moveTo(OrderStatus::Confirmed, $this->owner);
        $this->assertSame(0, Loyalty::balance($this->customer));

        $this->complete($order);
        $this->assertSame(25, Loyalty::balance($this->customer));
        $this->assertSame(25, $order->fresh()->points_earned);

        Loyalty::earn($order);
        $this->assertSame(25, Loyalty::balance($this->customer), 'an order earns once');
    }

    public function test_points_pay_for_a_part_of_the_order(): void
    {
        $this->rules();
        $this->give(300);

        // 20% of 50 JOD
        $this->checkout()->assertDontSee('Regulars')->call('togglePoints')->assertSee('Regulars')->set('reward', 'fifth')
            ->assertSet('totals.discount', 10.0)->assertSet('totals.due', 40.0)
            ->call('placeOrder')->assertHasNoErrors();

        $order = Order::sole();
        $this->assertSame([200, '10.00', '40.00'], [$order->points_used, $order->discount, $order->total]);
        $this->assertSame(100, Loyalty::balance($this->customer));

        $this->complete($order);
        $this->assertSame(140, Loyalty::balance($this->customer), 'earned on the 40 JOD paid');
    }

    public function test_points_are_not_used_unless_asked(): void
    {
        $this->rules();
        $this->give(300);

        $this->assertSame('50.00', $this->place()->total);
        $this->assertSame(300, Loyalty::balance($this->customer));
    }

    public function test_a_reward_out_of_reach_gives_nothing(): void
    {
        $this->rules();
        $this->give(99);
        $this->checkout()->call('togglePoints')->assertSee(__('loyalty.missing', ['n' => 1]))->set('reward', 'five')->assertSet('totals.discount', 0.0)
            ->call('placeOrder')->assertHasErrors('reward');

        // 30 JOD is more than 40% of 50 JOD, also with enough points
        $this->give(400);
        $this->checkout()->call('togglePoints')->assertSee(__('loyalty.too_big'))->set('reward', 'big')->assertSet('totals.discount', 0.0);
        $this->assertSame(0, Order::count());
    }

    public function test_the_owner_redeems_in_the_shop(): void
    {
        $this->rules();
        $this->give(150);

        Loyalty::redeemInShop($this->customer, 'five', $this->owner);
        $this->assertSame(50, Loyalty::balance($this->customer));
        $this->assertSame($this->owner->id, LoyaltyEntry::firstWhere('type', LoyaltyEntryType::Redeemed)->user_id);

        $this->expectException(InvalidArgumentException::class);
        Loyalty::redeemInShop($this->customer, 'five', $this->owner);
    }

    public function test_points_go_back_to_zero_for_one_customer_or_for_all(): void
    {
        $this->rules();
        $other = Customer::factory()->create();
        $this->give(150);
        Loyalty::adjust($other, 70, 'Test', $this->owner);

        $this->assertTrue(Loyalty::reset($this->customer, 'New season', $this->owner));
        $this->assertSame([0, 70], [Loyalty::balance($this->customer), Loyalty::balance($other)]);

        $this->assertSame(1, Loyalty::resetAll('New season', $this->owner));
        $this->assertSame(0, Loyalty::balance($other));
        $this->assertSame(150, LoyaltyEntry::firstWhere('customer_id', $this->customer->id)->points, 'the history stays');
    }

    public function test_a_cancelled_order_gives_the_points_back_once(): void
    {
        $this->rules();
        $this->give(300);
        $this->checkout()->set('reward', 'fifth')->call('placeOrder');

        $order = Order::sole();
        $order->moveTo(OrderStatus::Cancelled, $this->owner, 'Out of stock');
        Loyalty::giveBack($order);
        $this->assertSame(300, Loyalty::balance($this->customer));
    }

    public function test_a_discount_that_changed_meanwhile_is_not_charged_silently(): void
    {
        $this->rules();
        $this->give(300);
        $page = $this->checkout()->set('reward', 'fifth');
        $discount = $page->get('totals')['discount'];
        Loyalty::adjust($this->customer, -250, 'Test', $this->owner);

        try {
            app(PlaceOrder::class)->handle($this->customer, OrderChannel::Pickup, PaymentMethod::Cash, reward: 'fifth', pointsDiscount: $discount);
            $this->fail('The order was saved.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('reward', $e->errors());
        }
        $this->assertSame(0, Order::count());
    }

    public function test_points_end_after_the_time_the_owner_set(): void
    {
        $this->rules(['loyalty.expiry_months' => 6]);
        $this->give(300);

        $this->travel(5)->months();
        $this->assertSame(300, Loyalty::balance($this->customer));

        $this->travel(2)->months();
        $this->assertSame(0, Loyalty::balance($this->customer));

        $this->give(10);
        $this->assertSame(10, Loyalty::balance($this->customer), 'the old points stay gone');
        $this->assertSame(-300, LoyaltyEntry::firstWhere('type', LoyaltyEntryType::Expired)->points);
    }

    public function test_the_owner_cannot_take_more_than_there_is(): void
    {
        $this->rules();
        $this->give(50);

        $this->expectException(InvalidArgumentException::class);
        Loyalty::adjust($this->customer, -51, 'Too many', $this->owner);
    }

    public function test_the_customer_sees_the_balance(): void
    {
        $this->rules();
        $this->give(120);

        $this->get('/orders')->assertOk()->assertSee(__('loyalty.points_n', ['n' => 120]));
    }

    /** @param array<string, mixed> $more */
    private function rules(array $more = []): void
    {
        ShopSettings::setMany($more + [
            'loyalty.enabled' => true, 'loyalty.redeem' => true, 'loyalty.points_per_jod' => 1, 'loyalty.max_percent' => 40, 'loyalty.rewards' => [
                ['id' => 'five', 'title' => null, 'points' => 100, 'type' => 'amount', 'value' => 5],
                ['id' => 'fifth', 'title' => 'Regulars', 'points' => 200, 'type' => 'percent', 'value' => 20],
                ['id' => 'big', 'title' => null, 'points' => 250, 'type' => 'amount', 'value' => 30],
            ],
        ]);
    }

    private function give(int $points): void
    {
        Loyalty::adjust($this->customer, $points, 'Test', $this->owner);
    }

    private function checkout(): Testable
    {
        return Livewire::test(Checkout::class)->call('proceed')->set('method', 'pickup');
    }

    private function place(): Order
    {
        $this->checkout()->call('placeOrder')->assertHasNoErrors();

        return Order::latest('id')->first();
    }

    private function complete(Order $order): void
    {
        while ($order->status !== OrderStatus::Completed) {
            $order->moveTo($order->status->next($order->channel), $this->owner);
        }
    }
}
