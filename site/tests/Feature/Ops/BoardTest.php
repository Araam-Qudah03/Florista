<?php

namespace Tests\Feature\Ops;

use App\Enums\OrderStatus;
use App\Livewire\Ops\Board;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\SalesUnit;
use App\Models\User;
use App\Models\WaiterCall;
use App\Shop\ShopStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class BoardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_the_team_sign_in(): void
    {
        $this->get('/ops')->assertRedirect('/ops/login');
        $this->get('/ops/qr')->assertRedirect('/ops/login');
    }

    public function test_customers_accounts_without_the_team_flag_are_refused(): void
    {
        $this->actingAs(User::factory()->create())->get('/ops')->assertForbidden();
    }

    public function test_the_team_signs_in_with_email_and_password(): void
    {
        $team = User::factory()->staff()->create(['email' => 'team@florista.test']);

        $this->post('/ops/login', ['email' => 'team@florista.test', 'password' => 'wrong-password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/ops/login', ['email' => 'team@florista.test', 'password' => 'password'])->assertRedirect('/ops');
        $this->assertAuthenticatedAs($team);

        $this->get('/ops')->assertOk()->assertSee(__('ops.title'));
    }

    public function test_new_orders_show_with_their_items(): void
    {
        $order = Order::factory()->atTable(SalesUnit::factory()->create(['number' => 12]))->create(['number' => 1001, 'notes' => 'Deliver before noon']);
        OrderLine::factory()->for($order)->create([
            'qty' => 2,
            'name_ar' => 'باقة جوري أحمر',
            'options' => [['group_ar' => 'التغليف', 'group_en' => 'Wrapping', 'name_ar' => 'ورق مخملي', 'name_en' => 'Velvet paper', 'price' => 0]],
            'note' => 'Happy birthday card',
        ]);

        $this->actingAs(User::factory()->staff()->create());

        Livewire::test(Board::class)
            ->assertSee('#1001')
            ->assertSee('طاولة 12')
            ->assertSee('باقة جوري أحمر')
            ->assertSee('ورق مخملي')
            ->assertSee('Happy birthday card')
            ->assertSee('Deliver before noon')
            ->assertSeeHtml('data-ring="1"')
            ->assertSee(__('ops.accept'));
    }

    public function test_accept_confirms_and_status_buttons_move_the_order_on(): void
    {
        $team = User::factory()->staff()->create();
        $order = Order::factory()->create();
        $this->actingAs($team);

        $board = Livewire::test(Board::class)->call('accept', $order->id);
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);
        $this->assertSame($team->id, $order->statusChanges()->latest('id')->first()->user_id);

        $board->assertSee(__('ops.next.processing'))
            ->call('advance', $order->id)
            ->call('advance', $order->id)
            ->call('advance', $order->id);

        $this->assertSame(OrderStatus::Completed, $order->fresh()->status);
        $board->assertDontSee('#'.$order->number);
    }

    public function test_a_second_tap_on_an_accepted_order_changes_nothing(): void
    {
        $order = Order::factory()->status(OrderStatus::Confirmed)->create();
        $this->actingAs(User::factory()->staff()->create());

        Livewire::test(Board::class)->call('accept', $order->id)->assertSet('flash', __('ops.stale', ['n' => $order->number]));

        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);
    }

    public function test_cancel_asks_a_reason(): void
    {
        $order = Order::factory()->create();
        $this->actingAs(User::factory()->staff()->create());

        Livewire::test(Board::class)
            ->call('openCancel', $order->id)
            ->call('confirmCancel')
            ->assertHasErrors('cancelReason')
            ->set('cancelReason', 'Out of buns')
            ->call('confirmCancel')
            ->assertHasNoErrors()
            ->assertSet('cancelId', null);

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame('Out of buns', $order->fresh()->cancelReason());
    }

    public function test_the_shop_status_is_set_from_the_live_screen(): void
    {
        $this->actingAs(User::factory()->staff()->create());

        Livewire::test(Board::class)->call('setPaused')->assertSee(__('ops.status_paused'));
        $this->assertFalse(ShopStatus::acceptsOrders());

        Livewire::test(Board::class)->call('setOpen')->assertSee(__('ops.status_open'));
        $this->assertTrue(ShopStatus::acceptsOrders());

        Livewire::test(Board::class)
            ->set('busyExtra', 30)
            ->set('busyDuration', 60)
            ->call('setBusy')
            ->assertSee(__('ops.status_busy'))
            ->assertSee('+30 '.__('ops.min'));
        $this->assertSame(30, ShopStatus::extraMinutes());
    }

    public function test_waiter_calls_show_until_done(): void
    {
        $call = WaiterCall::factory()->create(['sales_unit_id' => SalesUnit::factory()->create(['number' => 5])->id, 'note' => 'Bill please']);
        $team = User::factory()->staff()->create();
        $this->actingAs($team);

        Livewire::test(Board::class)
            ->assertSee('طاولة 5')
            ->assertSee('Bill please')
            ->assertSeeHtml('data-ring="1"')
            ->call('handleCall', $call->id)
            ->assertDontSee('Bill please')
            ->assertSeeHtml('data-ring="0"');

        $this->assertSame($team->id, $call->fresh()->handled_by);
    }

    public function test_details_show_the_address_history_and_receipt(): void
    {
        Storage::fake('local');
        $path = UploadedFile::fake()->image('r.jpg')->store('receipts', 'local');
        $order = Order::factory()->delivery(6, 3)->create(['payment_method' => 'cliq', 'payment_status' => 'awaiting_review', 'receipt_path' => $path]);
        $order->statusChanges()->create(['to_status' => 'pending']);
        $team = User::factory()->staff()->create(['name' => 'Rami']);
        $this->actingAs($team);

        Livewire::test(Board::class)
            ->call('accept', $order->id)
            ->call('showDetails', $order->id)
            ->assertSee('Rose Building')
            ->assertSee('6 كم')
            ->assertSee('Rami')
            ->assertSee(__('ops.receipt_open'))
            ->assertSee(__('ops.print'));

        $this->get(route('ops.receipt', $order))->assertOk();
        $this->post('/ops/logout');
        $this->get(route('ops.receipt', $order))->assertRedirect('/ops/login');
    }

    public function test_the_qr_page_is_empty_until_the_shop_has_sales_units(): void
    {
        // The shop has no sales units today (source/admin-audit.md), so none are seeded
        $this->actingAs(User::factory()->staff()->create());

        $this->get('/ops/qr')->assertOk()->assertSee(__('ops.qr_empty'));
    }

    public function test_the_qr_page_prints_every_active_unit_in_the_platform_link_format(): void
    {
        $this->artisan('shop:units', ['kind' => 'table', 'numbers' => '1-4'])->assertSuccessful();
        $this->artisan('shop:units', ['kind' => 'street', 'numbers' => '1,2'])->assertSuccessful();
        $this->artisan('shop:units', ['kind' => 'table', 'numbers' => '4', '--off' => true])->assertSuccessful();
        $this->artisan('shop:units', ['kind' => 'sofa', 'numbers' => '1'])->assertFailed();
        $this->actingAs(User::factory()->staff()->create());

        $response = $this->get('/ops/qr')->assertOk();

        $this->assertSame(5, substr_count($response->getContent(), 'class="qr-card"'));
        $response->assertSee(url('/').'/?table=table-1&amp;source=qr', false)
            ->assertSee(url('/').'/?table=street-2&amp;source=qr', false)
            ->assertDontSee('table=table-4')
            ->assertSee('<svg', false)
            ->assertSeeInOrder([__('ops.qr_group.shop_table'), __('ops.qr_group.street')]);

        $this->get(route('ops.qr.download', SalesUnit::firstWhere(['number' => 1, 'kind' => 'shop_table'])))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="florista-qr-table-1.svg"');
    }

    public function test_the_dev_sign_in_exists_only_in_local_builds(): void
    {
        $this->post('/ops/login/dev')->assertNotFound();
        $this->assertGuest();
    }
}
