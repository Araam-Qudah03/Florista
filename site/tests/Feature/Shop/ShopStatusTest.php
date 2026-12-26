<?php

namespace Tests\Feature\Shop;

use App\Filament\Pages\ShopStatusPage;
use App\Livewire\Checkout;
use App\Livewire\Ops\Board;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShopStatusChange;
use App\Models\User;
use App\Shop\Cart;
use App\Shop\ShopStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The shop status: open, busy (extra preparation time, optional end that comes by itself) and paused, set by the
 * owner or the staff from the app, the live screen or the admin, and read the same on every device.
 */
class ShopStatusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Accept-Language', 'ar');
    }

    public function test_open_takes_orders_and_adds_nothing(): void
    {
        $this->assertTrue(ShopStatus::acceptsOrders());
        $this->assertSame(0, ShopStatus::extraMinutes());

        $this->get('/menu')->assertOk()->assertDontSee('class="closed-bar', false);
    }

    public function test_busy_takes_orders_and_shows_the_extra_delay_on_the_site(): void
    {
        ShopStatus::change(ShopStatus::BUSY, 20, 60, User::factory()->staff()->create(), 'api');

        $this->assertTrue(ShopStatus::acceptsOrders());
        $this->assertSame(20, ShopStatus::extraMinutes());
        $this->get('/menu')->assertOk()->assertSee(__('orders.busy_bar', ['m' => 20]), false)->assertSee('"busy_minutes":20', false);
    }

    public function test_paused_takes_no_orders_like_the_old_switch_when_off(): void
    {
        ShopStatus::change(ShopStatus::PAUSED, null, null, null, 'api');

        $this->assertFalse(ShopStatus::acceptsOrders());
        $this->get('/menu')->assertOk()->assertSee(__('orders.closed_bar'), false)->assertDontSee(__('orders.busy_bar', ['m' => 20]), false);
    }

    public function test_a_busy_order_adds_the_extra_minutes_to_the_preparation_time(): void
    {
        $product = Product::factory()->create(['price' => 25, 'prep_time_min' => 15]);
        app(Cart::class)->add($product->id, 1);
        ShopStatus::change(ShopStatus::BUSY, 20, null, null, 'test');
        session(['checkout.method' => 'pickup', 'customer_id' => Customer::factory()->create(['phone' => '0791234567'])->id]);

        Livewire::test(Checkout::class)
            ->call('proceed')
            ->assertSet('totals.eta', '35 '.__('shop.min'))
            ->call('placeOrder')
            ->assertHasNoErrors();

        $this->assertSame(35, Order::sole()->prep_minutes);
    }

    public function test_a_paused_shop_refuses_the_order_at_checkout(): void
    {
        Product::factory()->create(['price' => 25]);
        app(Cart::class)->add(Product::sole()->id, 1);
        ShopStatus::change(ShopStatus::PAUSED, null, null, null, 'test');
        session(['checkout.method' => 'pickup', 'customer_id' => Customer::factory()->create(['phone' => '0791234567'])->id]);

        Livewire::test(Checkout::class)->call('proceed')->call('placeOrder')->assertHasErrors('closed');

        $this->assertSame(0, Order::count());
    }

    public function test_busy_ends_by_itself_when_its_time_is_up(): void
    {
        ShopStatus::change(ShopStatus::BUSY, 30, 30, null, 'api');

        $this->travel(29)->minutes();
        $this->assertSame(ShopStatus::BUSY, ShopStatus::payload()['status']);
        $this->assertSame(30, ShopStatus::payload()['extra_minutes']);

        $this->travel(2)->minutes();
        $this->assertSame(ShopStatus::OPEN, ShopStatus::payload()['status']);
        $this->assertSame(0, ShopStatus::extraMinutes());
        $this->assertNull(ShopStatus::payload()['ends_at']);
        $this->get('/menu')->assertDontSee(__('orders.busy_bar', ['m' => 30]), false);

        $this->travelBack();
    }

    public function test_busy_without_an_end_lasts_until_someone_turns_it_off(): void
    {
        ShopStatus::change(ShopStatus::BUSY, 10, null, null, 'api');

        $this->travel(5)->hours();
        $this->assertSame(ShopStatus::BUSY, ShopStatus::payload()['status']);
        $this->assertNull(ShopStatus::payload()['ends_at']);

        ShopStatus::change(ShopStatus::OPEN, null, null, null, 'api');
        $this->assertSame(ShopStatus::OPEN, ShopStatus::payload()['status']);

        $this->travelBack();
    }

    public function test_busy_needs_one_of_the_delays_and_one_of_the_durations(): void
    {
        Sanctum::actingAs(User::factory()->staff()->create(), ['ops']);

        $this->putJson('/api/v1/settings/shop-status', ['status' => 'busy', 'duration_minutes' => 30])->assertUnprocessable()->assertJsonValidationErrors('extra_minutes');
        $this->putJson('/api/v1/settings/shop-status', ['status' => 'busy', 'extra_minutes' => 15, 'duration_minutes' => 30])->assertUnprocessable()->assertJsonValidationErrors('extra_minutes');
        $this->putJson('/api/v1/settings/shop-status', ['status' => 'busy', 'extra_minutes' => 20])->assertUnprocessable()->assertJsonValidationErrors('duration_minutes');
        $this->putJson('/api/v1/settings/shop-status', ['status' => 'busy', 'extra_minutes' => 20, 'duration_minutes' => 45])->assertUnprocessable()->assertJsonValidationErrors('duration_minutes');
        $this->putJson('/api/v1/settings/shop-status', ['status' => 'sleeping'])->assertUnprocessable()->assertJsonValidationErrors('status');

        $this->putJson('/api/v1/settings/shop-status', ['status' => 'busy', 'extra_minutes' => 45, 'duration_minutes' => null])
            ->assertOk()
            ->assertJsonPath('status', 'busy')
            ->assertJsonPath('extra_minutes', 45)
            ->assertJsonPath('ends_at', null);
    }

    public function test_the_live_screen_busy_without_an_end_is_until_turned_off(): void
    {
        Livewire::actingAs(User::factory()->owner()->create())
            ->test(Board::class)
            ->set('busyExtra', 45)
            ->set('busyDuration', '')
            ->call('setBusy')
            ->assertSee(__('ops.until_off'));

        $this->assertSame(ShopStatus::BUSY, ShopStatus::state()['status']);
        $this->assertNull(ShopStatus::state()['ends_at']);
        $this->assertSame(45, ShopStatus::extraMinutes());
    }

    public function test_owner_and_staff_can_both_set_the_status_and_guests_cannot(): void
    {
        $this->putJson('/api/v1/settings/shop-status', ['status' => 'paused'])->assertUnauthorized();

        Sanctum::actingAs(User::factory()->owner()->create(), ['ops']);
        $this->putJson('/api/v1/settings/shop-status', ['status' => 'busy', 'extra_minutes' => 10, 'duration_minutes' => 30])->assertOk()->assertJsonPath('status', 'busy');

        Sanctum::actingAs(User::factory()->staff()->create(), ['ops']);
        $this->putJson('/api/v1/settings/shop-status', ['status' => 'open'])->assertOk()->assertJsonPath('status', 'open');

        $this->assertSame(2, ShopStatusChange::count());
    }

    public function test_every_change_records_who_made_it_and_from_where(): void
    {
        $staff = User::factory()->staff()->create(['name' => 'Layla Staff']);
        Sanctum::actingAs($staff, ['ops']);

        $this->putJson('/api/v1/settings/shop-status', ['status' => 'busy', 'extra_minutes' => 20, 'duration_minutes' => 60])
            ->assertJsonPath('changed_by', 'Layla Staff');

        $change = ShopStatusChange::latest('id')->sole();
        $this->assertSame(ShopStatus::BUSY, $change->status);
        $this->assertSame(20, $change->extra_minutes);
        $this->assertSame($staff->id, $change->user_id);
        $this->assertSame('api', $change->source);
        $this->assertNotNull($change->ends_at);

        $owner = User::factory()->owner()->create();
        Livewire::actingAs($owner)->test(Board::class)->call('setPaused');

        $this->assertSame(['ops', $owner->id], [ShopStatusChange::latest('id')->value('source'), ShopStatusChange::latest('id')->value('user_id')]);
    }

    public function test_the_admin_page_sets_the_status_for_staff_and_records_it(): void
    {
        $staff = User::factory()->staff()->create();
        $this->actingAs($staff);

        $this->assertTrue(ShopStatusPage::canAccess());
        auth()->logout();
        $this->assertFalse(ShopStatusPage::canAccess());
        $this->actingAs($staff);

        Livewire::test(ShopStatusPage::class)
            ->set('data.status', 'busy')
            ->set('data.extra_minutes', 30)
            ->set('data.duration', '120')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(ShopStatus::BUSY, ShopStatus::state()['status']);
        $this->assertSame(['admin', $staff->id], [ShopStatusChange::latest('id')->value('source'), ShopStatusChange::latest('id')->value('user_id')]);
    }

    public function test_a_change_from_one_device_shows_on_another(): void
    {
        $phone = User::factory()->staff()->create();
        $laptop = User::factory()->owner()->create();

        Sanctum::actingAs($phone, ['ops']);
        $this->putJson('/api/v1/settings/shop-status', ['status' => 'busy', 'extra_minutes' => 30, 'duration_minutes' => 60])->assertOk();

        Sanctum::actingAs($laptop, ['ops']);
        $this->getJson('/api/v1/live')
            ->assertOk()
            ->assertJsonPath('shop_status.status', 'busy')
            ->assertJsonPath('shop_status.extra_minutes', 30)
            ->assertJsonPath('shop_status.changed_by', $phone->name)
            ->assertJsonPath('receiving', true);

        $this->getJson('/api/v1/settings/shop-status')->assertJsonPath('status', 'busy');
        $this->get('/menu')->assertSee(__('orders.busy_bar', ['m' => 30]), false);

        Livewire::actingAs($laptop)->test(Board::class)->assertSee(__('ops.status_busy'))->assertSee('+30 '.__('ops.min'));
    }

    public function test_the_old_receiving_endpoint_keeps_working_for_installed_apps(): void
    {
        Sanctum::actingAs(User::factory()->staff()->create(), ['ops']);

        $this->getJson('/api/v1/settings/receiving')->assertOk()->assertJsonPath('receiving', true)->assertJsonPath('status', 'open');

        $this->putJson('/api/v1/settings/receiving', ['receiving' => false])->assertOk()->assertJsonPath('receiving', false)->assertJsonPath('status', 'paused');
        $this->assertFalse(ShopStatus::acceptsOrders());

        $this->putJson('/api/v1/settings/receiving', ['receiving' => true])->assertOk()->assertJsonPath('receiving', true)->assertJsonPath('status', 'open');
        $this->assertSame('api', ShopStatusChange::latest('id')->value('source'));
    }

    public function test_the_migration_moves_the_receiving_switch_into_the_status(): void
    {
        $migration = require database_path('migrations/2026_12_26_140000_create_shop_status_changes_table.php');

        foreach ([[false, 'paused'], [true, 'open']] as [$receiving, $expected]) {
            $migration->down();
            DB::table('shop_settings')->where('key', 'receiving_orders')->delete();
            DB::table('shop_settings')->insert(['key' => 'receiving_orders', 'value' => json_encode($receiving), 'created_at' => now(), 'updated_at' => now()]);
            $migration->up();
            Cache::forget('shop_settings');

            $this->assertSame($expected, ShopStatus::state()['status']);
            $this->assertNull(DB::table('shop_settings')->where('key', 'receiving_orders')->value('value'));
            $this->assertSame('migration', ShopStatusChange::latest('id')->value('source'));
        }

        $this->assertSame(ShopStatus::OPEN, ShopStatus::state()['status']);
    }
}
