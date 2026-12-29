<?php

namespace Tests\Feature\Shop;

use App\Enums\OrderStatus;
use App\Livewire\OrderTracker;
use App\Models\Order;
use App\Models\User;
use App\Shop\DeliveryEstimate;
use App\Shop\ShopSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DeliveryEstimateTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{float, int, bool, array{int, int}}> */
    public static function distances(): array
    {
        return [
            'near the shop' => [4, 0, true, [30, 45]],
            'the edge of the area' => [20, 0, true, [30, 45]],
            'just past the area' => [20.5, 0, false, [75, 105]],
            'a far city' => [100, 0, false, [195, 225]],
            'a busy shop adds its minutes' => [4, 30, true, [60, 75]],
        ];
    }

    /** @param array{int, int} $minutes */
    #[DataProvider('distances')]
    public function test_the_time_follows_the_distance_and_the_area(float $km, int $prep, bool $express, array $minutes): void
    {
        $this->assertSame($express, DeliveryEstimate::isExpress($km));
        $this->assertSame($minutes, DeliveryEstimate::minutes($km, $prep));
    }

    public function test_the_owner_changes_the_area_or_turns_fast_delivery_off(): void
    {
        ShopSettings::set('delivery.express.max_km', 10);
        $this->assertTrue(DeliveryEstimate::isExpress(10));
        $this->assertFalse(DeliveryEstimate::isExpress(10.5));

        ShopSettings::set('delivery.express.enabled', false);
        $this->assertFalse(DeliveryEstimate::isExpress(1));
    }

    public function test_long_times_are_told_in_hours(): void
    {
        $this->assertSame('30–45 دقيقة', DeliveryEstimate::label(30, 45, 'ar'));
        $this->assertSame('من 55 د إلى 1 س 10 د', DeliveryEstimate::label(55, 70, 'ar'));
        $this->assertSame('3 h 15 min to 3 h 45 min', DeliveryEstimate::label(195, 225, 'en'));
    }

    public function test_the_window_starts_when_the_shop_accepts_and_moves_when_the_driver_leaves(): void
    {
        $this->travelTo('2027-01-10 15:00');
        $order = $this->order();
        $owner = User::factory()->owner()->create();
        $this->assertSame('30–45 دقيقة', $order->arrivalLabel('ar'));

        $this->travelTo('2027-01-10 15:10');
        $order->moveTo(OrderStatus::Confirmed, $owner);
        $this->assertSame('بين 3:40 م و 3:55 م', $order->fresh()->arrivalLabel('ar'));
        $this->assertFalse($order->isLate());

        $this->travelTo('2027-01-10 15:56');
        $this->assertTrue($order->isLate());

        $order->moveTo(OrderStatus::Processing, $owner);
        $order->moveTo(OrderStatus::Ready, $owner);
        $this->travelTo('2027-01-10 16:00');
        $order->moveTo(OrderStatus::OnTheWay, $owner);
        $this->assertSame('بين 4:05 م و 4:15 م', $order->fresh()->arrivalLabel('ar'));

        $order->moveTo(OrderStatus::Completed, $owner);
        $this->assertNull($order->arrivalLabel());
    }

    public function test_the_team_sets_the_arrival_time_with_the_order(): void
    {
        $this->travelTo('2027-01-10 15:00');
        $order = $this->order();
        Sanctum::actingAs(User::factory()->owner()->create(['name' => 'Rana']));
        $this->withHeader('Accept-Language', 'ar');
        $url = '/api/v1/orders/'.$order->reference;

        // Not before the order is accepted, and never a senseless time
        $this->putJson("$url/arrival", ['minutes' => 30])->assertConflict();
        $this->postJson("$url/accept", ['arrival_minutes' => 2])->assertUnprocessable();
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);

        $this->postJson("$url/accept", ['arrival_minutes' => 50])->assertOk()
            ->assertJsonPath('data.delivery.label', 'حوالي 3:50 م')
            ->assertJsonPath('data.delivery.set_by_shop', true);

        $this->putJson("$url/arrival", ['minutes' => 75])->assertOk()->assertJsonPath('data.delivery.label', 'حوالي 4:15 م');
        $this->assertDatabaseHas('change_logs', ['subject_type' => 'order', 'subject_label' => '#'.$order->number, 'user_name' => 'Rana']);

        session(['customer_id' => $order->customer_id]);
        Livewire::test(OrderTracker::class, ['order' => $order->fresh()])->assertSee('حوالي 4:15 م')->assertSee('1 س 15 د');

        // The driver leaving keeps the time the team chose
        foreach (['processing', 'ready', 'on_the_way'] as $status) {
            $this->postJson("$url/status", ['status' => $status])->assertOk()->assertJsonPath('data.delivery.label', 'حوالي 4:15 م');
        }
        $this->postJson("$url/status", ['status' => 'completed'])->assertOk();
        $this->putJson("$url/arrival", ['minutes' => 30])->assertConflict();
    }

    public function test_only_who_moves_orders_sets_the_arrival_time_and_only_for_deliveries(): void
    {
        $order = $this->order();
        $order->moveTo(OrderStatus::Confirmed);
        Sanctum::actingAs(User::factory()->staff()->create(['permissions' => ['orders.view']]));
        $this->putJson("/api/v1/orders/{$order->reference}/arrival", ['minutes' => 30])->assertForbidden();

        Sanctum::actingAs(User::factory()->owner()->create());
        $pickup = Order::factory()->create();
        $this->postJson("/api/v1/orders/{$pickup->reference}/accept", ['arrival_minutes' => 30])->assertOk()->assertJsonPath('data.delivery', null);
        $this->putJson("/api/v1/orders/{$pickup->reference}/arrival", ['minutes' => 30])->assertConflict();
    }

    public function test_other_channels_and_older_orders_have_no_arrival_time(): void
    {
        $owner = User::factory()->owner()->create();
        foreach ([Order::factory()->create(), Order::factory()->delivery()->create()] as $order) {
            $order->moveTo(OrderStatus::Confirmed, $owner);
            $this->assertNull($order->fresh()->arrivalLabel());
            $this->assertNull($order->fresh()->delivery_due_from);
        }
    }

    public function test_the_customer_sees_the_time_on_the_tracking_page(): void
    {
        $order = $this->order();
        session(['customer_id' => $order->customer_id]);

        Livewire::test(OrderTracker::class, ['order' => $order])
            ->assertSee(__('orders.arrival'))->assertSee('30–45 دقيقة')->assertDontSee(__('admin.fast'));
    }

    public function test_only_the_team_is_told_it_is_a_fast_delivery(): void
    {
        $this->order();
        $this->actingAs(User::factory()->owner()->create());

        $this->get('/ops')->assertOk()->assertSee(__('admin.fast'));
        foreach (['/home', '/menu', '/checkout'] as $url) {
            $this->get($url)->assertDontSee(__('admin.fast'));
        }
    }

    public function test_the_app_gets_the_time_and_fast_delivery(): void
    {
        $this->order();
        Sanctum::actingAs(User::factory()->owner()->create());

        $this->getJson('/api/v1/live')->assertOk()
            ->assertJsonPath('pending.0.delivery.express', true)
            ->assertJsonPath('pending.0.delivery.minutes_from', 30)
            ->assertJsonPath('pending.0.delivery.minutes_to', 45)
            ->assertJsonPath('pending.0.delivery.late', false);
    }

    public function test_the_logo_ends_every_page(): void
    {
        foreach (['/home', '/menu', '/about', '/contact', '/terms', '/privacy', '/checkout', '/orders', '/ops/login', '/admin/login'] as $url) {
            $this->get($url)->assertOk()->assertSee('images/site/baianati-light.png');
        }

        $this->actingAs(User::factory()->owner()->create());
        foreach (['/ops', '/admin'] as $url) {
            $this->get($url)->assertOk()->assertSee('images/site/baianati-light.png');
        }
    }

    private function order(): Order
    {
        return Order::factory()->delivery(4)->create(['express' => true, 'delivery_from_minutes' => 30, 'delivery_to_minutes' => 45]);
    }
}
