<?php

namespace App\Livewire;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Review;
use App\Shop\CustomerSession;
use App\Shop\Push\StaffPush;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * "Rate your order" on the page of a completed order: stars, and a few words if the customer likes. One for each
 * order. Like the home page's reviews it waits for the shop's approval, and shows the customer's first name only.
 */
class OrderReview extends Component
{
    #[Locked]
    public Order $order;

    public int|string|null $rating = null;

    public string $text = '';

    public function send(): void
    {
        abort_unless(CustomerSession::owns($this->order) && $this->order->refresh()->status === OrderStatus::Completed, 404);

        $this->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'text' => ['nullable', 'string', 'max:400'],
        ], ['rating.required' => __('orders.rate_pick')], ['rating' => __('shop.rv_rating'), 'text' => __('shop.rv_text')]);

        // A second press or a second tab changes nothing
        $review = Review::createOrFirst(['order_id' => $this->order->id], [
            'name' => Str::limit(Str::before(trim($this->order->customer_name), ' '), 40, ''),
            'rating' => (int) $this->rating,
            'text' => trim($this->text),
            'source' => 'customer',
            'approved' => false,
            'locale' => app()->getLocale(),
        ]);

        if ($review->wasRecentlyCreated) {
            StaffPush::newReview($review);
        }
    }

    public function render(): View
    {
        return view('livewire.order-review', ['review' => $this->order->review()->first()]);
    }
}
