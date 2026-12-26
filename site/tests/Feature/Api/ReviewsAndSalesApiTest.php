<?php

namespace Tests\Feature\Api;

use App\Enums\Permission;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use LogicException;
use Tests\TestCase;

class ReviewsAndSalesApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_shop_approves_hides_and_replies(): void
    {
        Sanctum::actingAs(User::factory()->allowedTo(Permission::ReviewsManage)->create(['name' => 'Sara']), ['ops']);
        $this->getJson('/api/v1/reviews')->assertOk()->assertJsonCount(0, 'data');

        $review = Review::factory()->create(['rating' => 4, 'text' => 'Lovely flowers']);
        $this->getJson('/api/v1/reviews?status=pending')->assertJsonPath('data.0.text', 'Lovely flowers')->assertJsonPath('data.0.product', null);

        $this->postJson("/api/v1/reviews/{$review->id}/approve")->assertOk()->assertJsonPath('data.status', 'approved');
        $this->assertTrue(Review::published()->whereKey($review->id)->exists());
        $this->postJson("/api/v1/reviews/{$review->id}/hide")->assertOk()->assertJsonPath('data.status', 'hidden');
        $this->assertFalse(Review::published()->whereKey($review->id)->exists());
        $this->putJson("/api/v1/reviews/{$review->id}/reply", ['reply' => 'شكراً لك'])->assertOk()->assertJsonPath('data.replied_by', 'Sara');
        $this->putJson("/api/v1/reviews/{$review->id}/reply", ['reply' => ''])->assertOk()->assertJsonPath('data.reply', null);
    }

    public function test_nobody_adds_a_review_or_changes_the_customers_words(): void
    {
        Sanctum::actingAs(User::factory()->owner()->create(), ['ops']);
        $review = Review::factory()->create(['rating' => 3, 'text' => 'So so']);

        $this->postJson('/api/v1/reviews', ['name' => 'x', 'rating' => 5, 'text' => 'Great'])->assertMethodNotAllowed();
        $this->putJson("/api/v1/reviews/{$review->id}", ['rating' => 5])->assertNotFound();
        $this->putJson("/api/v1/reviews/{$review->id}/reply", ['reply' => 'ok', 'rating' => 5, 'text' => 'Great'])->assertOk();
        $this->assertSame([3, 'So so'], [$review->fresh()->rating, $review->fresh()->text]);

        $this->expectException(LogicException::class);
        $review->fresh()->update(['rating' => 5]);
    }

    public function test_sales_add_up_without_margins_or_customers(): void
    {
        Sanctum::actingAs(User::factory()->allowedTo(Permission::SalesView)->create(), ['ops']);
        Order::factory()->count(2)->create(['total' => 10]);

        $answer = $this->getJson('/api/v1/sales?days=7')->assertOk()
            ->assertJsonPath('summary.orders', 2)->assertJsonPath('summary.sales', 20)->assertJsonCount(7, 'daily')->assertJsonMissingPath('summary.margin');
        $this->assertStringNotContainsString('phone', $answer->getContent());
        $this->getJson('/api/v1/sales?days=400')->assertUnprocessable();
    }
}
