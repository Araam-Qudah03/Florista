<?php

namespace App\Livewire;

use App\Models\Review;
use App\Shop\Push\StaffPush;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Validate;
use Livewire\Component;

/**
 * «شاركنا رأيك» on the home page: name, rating and text. The review is saved unapproved; it appears on the home
 * page only after the shop approves it (web admin, a later step). The team's app gets a push.
 */
class ReviewForm extends Component
{
    #[Validate('required|string|min:2|max:40')]
    public string $name = '';

    #[Validate('required|integer|between:1,5')]
    public int $rating = 5;

    #[Validate('required|string|min:10|max:400')]
    public string $text = '';

    public bool $sent = false;

    public function send(): void
    {
        $this->validate();

        $key = 'review:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 3)) {
            $this->addError('text', __('validation.throttle'));

            return;
        }
        RateLimiter::hit($key, 3600);

        $review = Review::create([
            'name' => trim($this->name),
            'rating' => $this->rating,
            'text' => trim($this->text),
            'source' => 'customer',
            'approved' => false,
            'locale' => app()->getLocale(),
        ]);
        StaffPush::newReview($review);

        $this->reset('name', 'rating', 'text');
        $this->sent = true;
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'name' => __('shop.rv_name'),
            'rating' => __('shop.rv_rating'),
            'text' => __('shop.rv_text'),
        ];
    }

    public function render(): View
    {
        return view('livewire.review-form');
    }
}
