<?php

namespace Tests\Feature\Api;

use App\Enums\BookingStatus;
use App\Enums\Permission;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookingsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_app_lists_answers_and_counts_bookings(): void
    {
        $booking = Booking::factory()->create();
        Booking::factory()->create(['status' => BookingStatus::Rejected]);
        Sanctum::actingAs(User::factory()->staff()->create(), ['ops']);

        $this->getJson('/api/v1/live')->assertOk()->assertJsonPath('bookings_waiting', 1)->assertJsonPath('counts.pending', 0);
        $this->getJson('/api/v1/bookings')->assertJsonCount(1, 'data')->assertJsonPath('data.0.next.*.status', ['confirmed', 'rejected']);
        $this->getJson('/api/v1/bookings?show=all')->assertJsonCount(2, 'data');

        $this->postJson("/api/v1/bookings/{$booking->reference}/status", ['status' => 'confirmed'])->assertOk()->assertJsonPath('data.status', 'confirmed');
        $this->postJson("/api/v1/bookings/{$booking->reference}/status", ['status' => 'rejected'])->assertStatus(409)->assertJsonPath('reason', 'stale');
        $this->getJson('/api/v1/live')->assertJsonPath('bookings_waiting', 0);
        $this->assertDatabaseHas('change_logs', ['subject_type' => 'booking', 'source' => 'api']);
    }

    public function test_suggesting_a_time_gives_the_whatsapp_message_and_a_taken_one_is_refused(): void
    {
        $day = today()->addDays(6)->toDateString();
        $booking = Booking::factory()->create();
        Booking::factory()->create(['date' => $day, 'time' => '14:00']);
        Sanctum::actingAs(User::factory()->staff()->create(), ['ops']);

        $times = collect($this->getJson("/api/v1/bookings/times?date={$day}")->assertOk()->json('times'))->pluck('state', 'time');
        $this->assertSame(['full', 'free'], [$times['14:00'], $times['15:00']]);

        $this->putJson("/api/v1/bookings/{$booking->reference}/time", ['date' => $day, 'time' => '14:00', 'suggest' => true])
            ->assertUnprocessable()->assertJsonPath('reason', 'taken');
        $url = $this->putJson("/api/v1/bookings/{$booking->reference}/time", ['date' => $day, 'time' => '15:00', 'suggest' => true])
            ->assertOk()->assertJsonPath('data.status', 'suggested')->json('data.whatsapp_url');
        $this->assertStringStartsWith('https://wa.me/96279', $url);
        $this->assertStringContainsString(rawurlencode($booking->reference), $url);
    }

    public function test_a_day_is_closed_once_and_opened_again(): void
    {
        Sanctum::actingAs(User::factory()->staff()->create(), ['ops']);
        $day = today()->addDays(3)->toDateString();

        $id = $this->postJson('/api/v1/bookings/blocks', ['date' => $day])->assertOk()->json('data.id');
        $this->postJson('/api/v1/bookings/blocks', ['date' => $day, 'reason' => 'عطلة'])->assertOk()->assertJsonPath('data.id', $id);
        $this->getJson("/api/v1/bookings/times?date={$day}")->assertUnprocessable()->assertJsonPath('reason', 'blocked_day');
        $this->deleteJson("/api/v1/bookings/blocks/{$id}")->assertOk();
        $this->getJson("/api/v1/bookings/times?date={$day}")->assertOk();
    }

    public function test_turning_a_customer_away_needs_the_permission_to_cancel(): void
    {
        $booking = Booking::factory()->create();
        Sanctum::actingAs(User::factory()->allowedTo(Permission::OrdersView, Permission::OrdersStatus)->create(), ['ops']);

        $this->getJson("/api/v1/bookings/{$booking->reference}")->assertJsonPath('data.next.*.status', ['confirmed']);
        $this->postJson("/api/v1/bookings/{$booking->reference}/status", ['status' => 'rejected'])->assertForbidden();
        $this->assertSame(BookingStatus::Pending, $booking->fresh()->status);
    }

    public function test_an_account_without_orders_sees_no_bookings(): void
    {
        Booking::factory()->create();
        Sanctum::actingAs(User::factory()->allowedTo(Permission::ProductsView)->create(), ['ops']);

        $this->getJson('/api/v1/live')->assertJsonPath('bookings_waiting', 0);
        $this->getJson('/api/v1/bookings')->assertForbidden();
    }
}
