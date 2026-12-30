<?php

namespace Tests\Feature\Api;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\SalesUnit;
use App\Models\User;
use App\Models\WaiterCall;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderEndpointsTest extends TestCase
{
    use RefreshDatabase;

    private User $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->team = User::factory()->staff()->create(['name' => 'Rami']);
        Sanctum::actingAs($this->team, ['ops']);
        $this->withHeader('Accept-Language', 'ar');
    }

    public function test_live_lists_pending_and_working_orders_and_waiter_calls(): void
    {
        $new = Order::factory()->atTable(SalesUnit::factory()->create(['number' => 7]))->create(['number' => 1001]);
        OrderLine::factory()->for($new)->create([
            'qty' => 2, 'name_ar' => 'باقة جوري أحمر', 'name_en' => 'Red roses bouquet', 'note' => 'Happy birthday card',
            'options' => [['group_ar' => 'التغليف', 'group_en' => 'Wrapping', 'name_ar' => 'ورق مخملي', 'name_en' => 'Velvet paper', 'price' => 0]],
        ]);
        Order::factory()->status(OrderStatus::Processing)->create(['number' => 1002]);
        Order::factory()->status(OrderStatus::Completed)->create(['number' => 1003]);
        WaiterCall::factory()->create(['note' => 'Bill please']);

        $this->getJson('/api/v1/live')
            ->assertOk()
            ->assertJsonPath('receiving', true)
            ->assertJsonPath('counts', ['pending' => 1, 'working' => 1, 'waiter_calls' => 1])
            ->assertJsonPath('pending.0.number', 1001)
            ->assertJsonPath('pending.0.place', 'طاولة 7')
            ->assertJsonPath('pending.0.next_status', 'confirmed')
            ->assertJsonPath('pending.0.next_label', 'قبول')
            ->assertJsonPath('pending.0.lines.0.qty', 2)
            ->assertJsonPath('pending.0.lines.0.options.0.name', 'ورق مخملي')
            ->assertJsonPath('pending.0.lines.0.note', 'Happy birthday card')
            ->assertJsonPath('working.0.number', 1002)
            ->assertJsonPath('working.0.next_status', 'ready')
            ->assertJsonPath('waiter_calls.0.note', 'Bill please')
            ->assertJsonPath('poll_seconds', 2)
            ->assertJsonMissing(['number' => 1003]);

        // The app asks for English: the same order with English labels and names
        $this->withHeader('Accept-Language', 'en')->getJson('/api/v1/live')
            ->assertOk()
            ->assertJsonPath('pending.0.place', 'Table 7')
            ->assertJsonPath('pending.0.next_label', 'Accept')
            ->assertJsonPath('pending.0.lines.0.options.0.name', 'Velvet paper');
    }

    public function test_order_details_include_the_address_and_history(): void
    {
        $order = Order::factory()->delivery(6, 3)->create();
        $order->statusChanges()->create(['to_status' => 'pending']);

        $this->getJson('/api/v1/orders/'.$order->reference)
            ->assertOk()
            ->assertJsonPath('data.channel', 'delivery')
            ->assertJsonPath('data.address.distance_km', 6)
            ->assertJsonPath('data.address.map_url', 'https://www.google.com/maps/search/?api=1&query='.rawurlencode('Rose Building, University Street, Irbid, Jordan'))
            ->assertJsonPath('data.totals.delivery_fee', 3)
            ->assertJsonPath('data.history.0.status', 'pending')
            ->assertJsonPath('data.history.0.by', null);
    }

    public function test_accept_confirms_and_records_who(): void
    {
        $order = Order::factory()->create();

        $this->postJson("/api/v1/orders/{$order->reference}/accept")
            ->assertOk()
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.next_status', 'processing')
            ->assertJsonPath('data.history.0.by', 'Rami');

        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);
    }

    public function test_status_moves_one_step_at_a_time(): void
    {
        $order = Order::factory()->delivery()->status(OrderStatus::Confirmed)->create();

        $this->postJson("/api/v1/orders/{$order->reference}/status", ['status' => 'ready'])->assertConflict()
            ->assertJsonPath('order.status', 'confirmed');

        foreach (['processing', 'ready', 'on_the_way', 'completed'] as $status) {
            $this->postJson("/api/v1/orders/{$order->reference}/status", ['status' => $status])->assertOk()->assertJsonPath('data.status', $status);
        }

        $this->postJson("/api/v1/orders/{$order->reference}/status", ['status' => 'pending'])->assertUnprocessable();
        $this->postJson("/api/v1/orders/{$order->reference}/status", ['status' => 'cancelled'])->assertUnprocessable();
    }

    public function test_pickup_orders_have_no_on_the_way(): void
    {
        $order = Order::factory()->status(OrderStatus::Ready)->create();

        $this->postJson("/api/v1/orders/{$order->reference}/status", ['status' => 'on_the_way'])->assertConflict();
        $this->postJson("/api/v1/orders/{$order->reference}/status", ['status' => 'completed'])->assertOk();
    }

    public function test_cancel_needs_a_reason(): void
    {
        $order = Order::factory()->status(OrderStatus::Processing)->create();

        $this->postJson("/api/v1/orders/{$order->reference}/cancel")->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->postJson("/api/v1/orders/{$order->reference}/cancel", ['reason' => 'Out of buns'])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.can_cancel', false);

        $this->assertSame('Out of buns', $order->fresh()->cancelReason());
    }

    public function test_a_second_device_gets_a_conflict_with_the_fresh_order(): void
    {
        $order = Order::factory()->status(OrderStatus::Confirmed)->create();

        $this->postJson("/api/v1/orders/{$order->reference}/accept")
            ->assertConflict()
            ->assertJsonPath('order.status', 'confirmed');
    }

    public function test_the_cliq_receipt_downloads_with_the_token(): void
    {
        Storage::fake('local');
        $path = UploadedFile::fake()->image('r.jpg')->store('receipts', 'local');
        $order = Order::factory()->cliq($path)->create();

        $this->getJson('/api/v1/live')->assertJsonPath('pending.0.payment.status', 'awaiting_review')
            ->assertJsonPath('pending.0.payment.receipt_url', route('api.v1.orders.receipt', $order));
        $this->get('/api/v1/orders/'.$order->reference.'/receipt')->assertOk();
    }

    public function test_today_lists_what_was_completed_today_whatever_day_it_came(): void
    {
        $this->travelTo('2027-01-10 15:00');
        [$old, $yesterdays, $open] = Order::factory()->count(3)->status(OrderStatus::Ready)->create();
        $yesterdays->moveTo(OrderStatus::Completed);
        $this->travelTo('2027-01-11 09:00');
        $old->moveTo(OrderStatus::Completed);
        Sanctum::actingAs(User::factory()->owner()->create());

        $this->getJson('/api/v1/orders/today')->assertOk()->assertJsonPath('data', [])
            ->assertJsonCount(1, 'completed')->assertJsonPath('completed.0.number', $old->number);
        $this->assertTrue($open->fresh()->status->isOpen());
    }

    public function test_the_team_downloads_the_user_guide(): void
    {
        app('auth')->forgetGuards();
        $this->getJson('/api/v1/guide')->assertUnauthorized();
        Sanctum::actingAs(User::factory()->staff()->create());
        $this->get('/api/v1/guide')->assertOk()->assertDownload('florista-user-guide.pdf');
    }

    public function test_today_lists_every_order_of_the_day_with_totals(): void
    {
        Order::factory()->create(['number' => 1001, 'total' => 5]);
        Order::factory()->status(OrderStatus::Completed)->create(['number' => 1002, 'total' => 7.5]);
        Order::factory()->status(OrderStatus::Cancelled)->create(['number' => 1003, 'total' => 9]);
        Order::factory()->create(['number' => 1000, 'created_at' => now()->subDay()]);

        $this->getJson('/api/v1/orders/today')
            ->assertOk()
            ->assertJsonPath('date', today()->toDateString())
            ->assertJsonPath('summary', ['orders' => 2, 'cancelled' => 1, 'open' => 1, 'sales' => 12.5])
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.number', 1003)
            ->assertJsonMissing(['number' => 1000]);
    }

    public function test_an_unknown_order_is_404(): void
    {
        $this->getJson('/api/v1/orders/nope')->assertNotFound();
    }
}
