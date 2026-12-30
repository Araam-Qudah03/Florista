<?php

namespace Tests\Feature\Shop;

use App\Enums\OrderStatus;
use App\Livewire\OrderReview;
use App\Livewire\OrderTracker;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Review;
use App\Shop\CustomerSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OrderReviewTest extends TestCase
{
    use RefreshDatabase;

    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();

        $customer = CustomerSession::signIn('Test Guest', '0791234567');
        $this->order = Order::factory()->create(['customer_id' => $customer->id, 'customer_name' => 'Test Guest', 'status' => OrderStatus::Ready]);
    }

    public function test_the_stars_appear_by_themselves_once_the_order_is_completed(): void
    {
        $page = Livewire::test(OrderTracker::class, ['order' => $this->order])->assertDontSee(__('orders.rate_h'));
        $this->get('/orders')->assertDontSee(__('orders.rate_h'));

        $this->order->forceFill(['status' => OrderStatus::Completed])->save();
        $page->call('$refresh')->assertSee(__('orders.rate_h'));
        $this->get('/orders')->assertSee(__('orders.rate_h'));
    }

    public function test_every_step_is_checked_once_the_order_is_completed(): void
    {
        $page = Livewire::test(OrderTracker::class, ['order' => $this->order])->assertSeeHtml('<li class="on">');

        $this->order->forceFill(['status' => OrderStatus::Completed])->save();
        $page->call('$refresh')->assertDontSeeHtml('<li class="on">');
        $this->assertSame(substr_count($page->html(), 'class="dot"'), substr_count($page->html(), '>✓</span>'));
    }

    public function test_one_rating_for_each_order_waits_for_the_shop(): void
    {
        $this->order->forceFill(['status' => OrderStatus::Completed])->save();
        $form = Livewire::test(OrderReview::class, ['order' => $this->order]);
        $second = Livewire::test(OrderReview::class, ['order' => $this->order]);

        $form->call('send')->assertHasErrors('rating');
        $form->set('rating', 9)->call('send')->assertHasErrors('rating');
        $form->set('rating', '4')->call('send')->assertHasNoErrors()->assertSee(__('orders.rate_thanks'));
        $second->set('rating', '1')->call('send');

        $review = Review::sole();
        $this->assertSame([$this->order->id, 4, '', 'Test', 'pending'], [$review->order_id, $review->rating, $review->text, $review->name, $review->status()]);
        $this->get('/orders')->assertDontSee(__('orders.rate_h'));

        // Stars without words also fit on the home page once approved
        $review->update(['approved' => true]);
        $this->get('/home')->assertOk()->assertSee(__('shop.rv_stars', ['n' => 4]));
    }

    public function test_only_the_customer_of_a_completed_order_can_rate_it(): void
    {
        Livewire::test(OrderReview::class, ['order' => $this->order])->set('rating', 5)->call('send')->assertNotFound();

        $this->order->forceFill(['status' => OrderStatus::Completed, 'customer_id' => Customer::factory()->create()->id])->save();
        Livewire::test(OrderReview::class, ['order' => $this->order])->set('rating', 5)->call('send')->assertNotFound();
        $this->assertSame(0, Review::count());
    }
}
