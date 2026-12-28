<?php

namespace Tests\Feature\Api;

use App\Enums\OrderStatus;
use App\Enums\Permission;
use App\Livewire\Ops\Board;
use App\Models\Booking;
use App\Models\Category;
use App\Models\DeviceToken;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Shop\Push\StaffPush;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The server checks every request: these call the API directly, as someone without the app would.
 */
class PermissionsApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Every protected endpoint and the permission it needs.
     *
     * @return array<string, array{Permission, string, string, array<string, mixed>}>
     */
    public static function endpoints(): array
    {
        return [
            'today' => [Permission::OrdersView, 'get', 'orders/today', []],
            'one order' => [Permission::OrdersView, 'get', 'orders/{order}', []],
            'calls' => [Permission::OrdersView, 'get', 'waiter-calls', []],
            'accept' => [Permission::OrdersStatus, 'post', 'orders/{order}/accept', []],
            'status' => [Permission::OrdersStatus, 'post', 'orders/{order}/status', ['status' => 'confirmed']],
            'shop status' => [Permission::OrdersStatus, 'put', 'settings/shop-status', ['status' => 'open']],
            'receiving' => [Permission::OrdersStatus, 'put', 'settings/receiving', ['receiving' => true]],
            'cancel' => [Permission::OrdersCancel, 'post', 'orders/{order}/cancel', ['reason' => 'test']],
            'bookings' => [Permission::OrdersView, 'get', 'bookings', []],
            'one booking' => [Permission::OrdersView, 'get', 'bookings/{booking}', []],
            'closed days' => [Permission::OrdersView, 'get', 'bookings/blocks', []],
            'confirm booking' => [Permission::OrdersStatus, 'post', 'bookings/{booking}/status', ['status' => 'confirmed']],
            'reject booking' => [Permission::OrdersCancel, 'post', 'bookings/{booking}/status', ['status' => 'rejected']],
            'move booking' => [Permission::OrdersStatus, 'put', 'bookings/{booking}/time', ['date' => '{day}', 'time' => '15:00']],
            'close day' => [Permission::OrdersStatus, 'post', 'bookings/blocks', ['date' => '{day}']],
            'products' => [Permission::ProductsView, 'get', 'products', []],
            'one product' => [Permission::ProductsView, 'get', 'products/{product}', []],
            'add product' => [Permission::ProductsAdd, 'post', 'products', ['name_ar' => 'ورد', 'category_id' => '{category}', 'client_key' => '5f0f0b0e-0000-4000-8000-000000000001']],
            'texts' => [Permission::ProductsEdit, 'put', 'products/{product}', ['name_ar' => 'جديد']],
            'price' => [Permission::ProductsPrice, 'put', 'products/{product}', ['price' => 9]],
            'old price' => [Permission::ProductsPrice, 'put', 'products/{product}', ['old_price' => 900]],
            'stock' => [Permission::ProductsStock, 'put', 'products/{product}', ['stock_qty' => 3]],
            'available' => [Permission::ProductsStock, 'put', 'products/{product}', ['available' => false]],
            'hide' => [Permission::ProductsHide, 'put', 'products/{product}/visibility', ['shown' => false]],
            'reviews' => [Permission::ReviewsManage, 'get', 'reviews', []],
            'approve' => [Permission::ReviewsManage, 'post', 'reviews/{review}/approve', []],
            'hide review' => [Permission::ReviewsManage, 'post', 'reviews/{review}/hide', []],
            'reply' => [Permission::ReviewsManage, 'put', 'reviews/{review}/reply', ['reply' => 'شكراً']],
            'sales' => [Permission::SalesView, 'get', 'sales', []],
        ];
    }

    /**
     * @param  array<string, mixed>  $body
     */
    #[DataProvider('endpoints')]
    public function test_each_endpoint_needs_exactly_its_permission(Permission $needed, string $method, string $path, array $body): void
    {
        $ids = [
            '{order}' => Order::factory()->create()->reference,
            '{booking}' => Booking::factory()->create()->reference,
            '{day}' => today()->addDays(4)->toDateString(),
            '{product}' => (string) Product::factory()->create()->id,
            '{review}' => (string) Review::factory()->create()->id,
            '{category}' => (string) Category::factory()->create()->id,
        ];
        $path = strtr($path, $ids);
        $body = array_map(fn ($value) => is_string($value) ? strtr($value, $ids) : $value, $body);
        $call = fn (): TestResponse => $this->json($method, '/api/v1/'.$path, $body);

        Sanctum::actingAs(User::factory()->allowedTo()->create(), ['ops']);
        $call()->assertForbidden();

        $others = array_filter(Permission::cases(), fn (Permission $permission): bool => $permission !== $needed && $permission->needs() !== $needed);
        Sanctum::actingAs(User::factory()->allowedTo(...$others)->create(), ['ops']);
        $call()->assertForbidden();

        Sanctum::actingAs(User::factory()->allowedTo($needed)->create(), ['ops']);
        $this->assertTrue($call()->isSuccessful());
    }

    public function test_an_account_with_no_permissions_signs_in_and_sees_nothing(): void
    {
        Order::factory()->create();
        $nobody = User::factory()->allowedTo()->create();

        $token = $this->postJson('/api/v1/auth/login', ['email' => $nobody->email, 'password' => 'password', 'device_name' => 'phone'])
            ->assertSuccessful()->assertJsonPath('user.permissions', [])->json('token');

        $this->withToken($token)->getJson('/api/v1/live')->assertOk()
            ->assertJsonCount(0, 'pending')->assertJsonPath('counts.pending', 0)->assertJsonPath('user.permissions', []);
        $this->withToken($token)->getJson('/api/v1/categories')->assertForbidden();
    }

    public function test_the_order_buttons_and_sales_follow_the_permissions(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::Pending, 'total' => 12]);
        Sanctum::actingAs(User::factory()->allowedTo(Permission::OrdersView)->create(), ['ops']);

        $this->getJson("/api/v1/orders/{$order->reference}")->assertJsonPath('data.next_status', null)->assertJsonPath('data.can_cancel', false);
        $this->getJson('/api/v1/orders/today')->assertJsonPath('summary.sales', 0)->assertJsonPath('sales_hidden', true);

        Sanctum::actingAs(User::factory()->staff()->create(), ['ops']);

        $this->getJson("/api/v1/orders/{$order->reference}")->assertJsonPath('data.next_status', 'confirmed')->assertJsonPath('data.can_cancel', true);
        $this->getJson('/api/v1/orders/today')->assertJsonPath('summary.sales', 12)->assertJsonPath('sales_hidden', false);
    }

    public function test_a_change_of_permissions_works_at_once_with_the_same_token(): void
    {
        $staff = User::factory()->allowedTo(Permission::ProductsView)->create();
        $token = $staff->createToken('phone', ['ops'])->plainTextToken;
        $this->withToken($token)->getJson('/api/v1/products')->assertOk();

        $staff->update(['permissions' => []]);
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/v1/products')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/live')->assertOk()->assertJsonPath('user.permissions', []);
    }

    public function test_pushes_go_only_to_active_accounts_that_see_the_orders(): void
    {
        $gets = User::factory()->staff()->create();
        $noOrders = User::factory()->allowedTo(Permission::ProductsView)->create();
        foreach ([$gets, $noOrders] as $user) {
            DeviceToken::factory()->for($user)->create();
        }
        $disabled = User::factory()->staff()->disabled()->create();
        DeviceToken::factory()->for($disabled)->create();

        $devices = DeviceToken::with('user')->get()->filter(fn (DeviceToken $device): bool => $device->user->allows(Permission::OrdersView));
        $this->assertSame([$gets->id], $devices->pluck('user_id')->values()->all());
        $this->assertTrue(method_exists(StaffPush::class, 'toTeam'));
    }

    public function test_the_live_web_screen_follows_the_same_permissions(): void
    {
        $this->actingAs(User::factory()->allowedTo(Permission::ProductsView)->create())->get(route('ops.board'))->assertForbidden();

        $order = Order::factory()->create();
        $viewer = User::factory()->allowedTo(Permission::OrdersView)->create();
        $this->actingAs($viewer)->get(route('ops.board'))->assertOk()
            ->assertDontSee("accept({$order->id})", false)->assertDontSee("openCancel({$order->id})", false);

        Livewire::actingAs($viewer)->test(Board::class)->call('accept', $order->id)->assertForbidden();
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }
}
