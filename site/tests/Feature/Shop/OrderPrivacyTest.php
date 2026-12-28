<?php

namespace Tests\Feature\Shop;

use App\Livewire\OrderTracker;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OrderPrivacyTest extends TestCase
{
    use RefreshDatabase;

    private Customer $mine;

    private Order $myOrder;

    private Order $theirOrder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mine = Customer::factory()->create();
        $this->myOrder = Order::factory()->delivery(4, 2)->create(['customer_id' => $this->mine->id]);
        $this->theirOrder = Order::factory()->delivery(4, 2)->create(['customer_id' => Customer::factory()->create()->id]);
    }

    public function test_a_customer_sees_only_their_own_orders(): void
    {
        $this->withSession(['customer_id' => $this->mine->id])->get('/orders')->assertOk()
            ->assertSee($this->myOrder->reference)->assertDontSee($this->theirOrder->reference);

        $this->get(route('orders.show', $this->myOrder))->assertOk();
        $this->get(route('orders.show', $this->theirOrder))->assertNotFound();
    }

    public function test_a_visitor_sees_no_orders_even_with_the_link(): void
    {
        $this->get('/orders')->assertOk()->assertDontSee($this->myOrder->reference);
        $this->get(route('orders.show', $this->myOrder))->assertNotFound();
        $this->get('/orders/'.$this->myOrder->number)->assertNotFound();
        $this->get('/orders/'.$this->myOrder->id)->assertNotFound();
    }

    public function test_signing_out_hides_the_orders_and_the_address(): void
    {
        $this->withSession(['customer_id' => $this->mine->id, 'checkout.address' => ['street' => 'Test Street']])
            ->post(route('orders.sign-out'))->assertRedirect(route('orders.index'))
            ->assertSessionMissing('customer_id')->assertSessionMissing('checkout.address');

        $this->get(route('orders.show', $this->myOrder))->assertNotFound();
    }

    public function test_an_open_tracking_page_stops_for_the_next_customer(): void
    {
        session(['customer_id' => $this->mine->id]);
        $page = Livewire::test(OrderTracker::class, ['order' => $this->myOrder])->assertOk();

        session(['customer_id' => $this->theirOrder->customer_id]);
        $page->call('$refresh')->assertStatus(404);
    }

    public function test_the_browser_keeps_no_copy_of_the_orders(): void
    {
        $header = (string) $this->withSession(['customer_id' => $this->mine->id])->get('/orders')->headers->get('Cache-Control');

        $this->assertStringContainsString('no-store', $header);
    }
}
