<?php

namespace Tests\Feature\Api;

use App\Enums\OrderStatus;
use App\Enums\Permission;
use App\Livewire\Checkout;
use App\Livewire\ContactForm;
use App\Livewire\OrderReview;
use App\Models\Booking;
use App\Models\ContactMessage;
use App\Models\DeviceToken;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use App\Shop\CustomerSession;
use App\Shop\Push\FcmClient;
use App\Shop\Push\StaffPush;
use GuzzleHttp\Psr7\Response as PsrResponse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Mockery\MockInterface;
use Tests\TestCase;

/**
 * The app's notifications with the usual message sound, and the numbers of what nobody opened yet.
 */
class UnseenApiTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, array<string, array<string, mixed>>> The pushes by type and device token */
    private array $sent = [];

    public function test_the_numbers_go_when_the_section_is_opened_and_only_for_that_account(): void
    {
        Booking::factory()->create();
        Review::factory()->create(['approved' => true]);
        Review::factory()->create(['approved' => false]);
        ContactMessage::factory()->create(['read_at' => null]);
        $owner = User::factory()->owner()->create();
        Sanctum::actingAs($owner, ['ops']);

        $this->getJson('/api/v1/live')->assertJsonPath('unseen', ['bookings' => 1, 'reviews' => 1, 'messages' => 1]);
        $this->postJson('/api/v1/seen', ['section' => 'reviews'])->assertNoContent();
        $this->getJson('/api/v1/live')->assertJsonPath('unseen', ['bookings' => 1, 'reviews' => 0, 'messages' => 1])
            ->assertJsonPath('bookings_waiting', 1)->assertJsonPath('messages_new', 1);

        Review::factory()->create(['approved' => false]);
        $this->getJson('/api/v1/live')->assertJsonPath('unseen.reviews', 1);

        Sanctum::actingAs(User::factory()->owner()->create(), ['ops']);
        $this->getJson('/api/v1/live')->assertJsonPath('unseen.reviews', 2);
    }

    public function test_an_account_counts_and_opens_only_its_own_sections(): void
    {
        Review::factory()->create(['approved' => false]);
        ContactMessage::factory()->create(['read_at' => null]);
        Sanctum::actingAs(User::factory()->allowedTo(Permission::OrdersView)->create(), ['ops']);

        $this->getJson('/api/v1/live')->assertJsonPath('unseen', ['bookings' => 0, 'reviews' => 0, 'messages' => 0]);
        $this->postJson('/api/v1/seen', ['section' => 'reviews'])->assertForbidden();
        $this->postJson('/api/v1/seen', ['section' => 'orders'])->assertUnprocessable();
    }

    public function test_reviews_messages_and_bookings_use_the_message_sound_and_orders_keep_the_alarm(): void
    {
        $this->fakeFirebase();
        $reviews = $this->deviceOf(Permission::ReviewsManage);
        $messages = $this->deviceOf(Permission::MessagesManage);
        $orders = $this->deviceOf(Permission::OrdersView);

        $customer = CustomerSession::signIn('Test Guest', '0791234567');
        $order = Order::factory()->create(['customer_id' => $customer->id, 'customer_name' => 'Test Guest', 'status' => OrderStatus::Completed]);
        Livewire::test(OrderReview::class, ['order' => $order])->set('rating', 4)->set('text', 'Lovely')->call('send')->call('send');
        $this->app->terminate();
        $this->assertSame([$reviews], array_keys($this->sent['new_review']));
        $this->assertSame(['type' => 'new_review', 'review' => (string) Review::sole()->id], $this->sent['new_review'][$reviews]['data']);
        $this->assertStringContainsString('★★★★', $this->sent['new_review'][$reviews]['notification']['title']);
        $this->assertSame('Test — Lovely', $this->sent['new_review'][$reviews]['notification']['body']);
        $this->assertQuiet('new_review', $reviews);

        Livewire::test(ContactForm::class)->set('firstName', 'Rana')->set('lastName', 'Test')->set('phone', '0791234567')
            ->set('email', 'rana@example.com')->set('message', 'Do you deliver to Irbid?')->call('send')->assertHasNoErrors();
        $this->app->terminate();
        $this->assertSame([$messages], array_keys($this->sent['new_message']));
        $this->assertQuiet('new_message', $messages);

        app(StaffPush::class)->sendNewBooking(Booking::factory()->create()->id);
        $this->assertSame([$orders], array_keys($this->sent['new_booking']));
        $this->assertQuiet('new_booking', $orders);

        app(StaffPush::class)->sendNewOrder($order->id);
        $this->assertSame(['florista_orders', 'florista_alarm'], $this->channelAndSound('new_order', $orders));
    }

    public function test_a_place_without_a_delivery_price_is_told_to_the_admin_alone_and_once(): void
    {
        $this->fakeFirebase();
        config(['services.google_maps.browser_key' => 'browser', 'services.google_maps.server_key' => 'server']);
        Http::fake(['routes.googleapis.com/*' => Http::response(['routes' => [['distanceMeters' => 29400]]])]);
        $admin = DeviceToken::factory()->for(User::factory()->owner()->create())->create()->token;
        $this->deviceOf(Permission::OrdersView);
        CustomerSession::signIn('Test Guest', '0791234567');
        $checkout = Livewire::test(Checkout::class);

        $checkout->call('setPoint', 31.95, 35.93, 'Amman');
        $this->app->terminate();
        $this->assertSame([], $this->sent);

        $checkout->call('setPoint', 32.3326, 35.7517, 'Ajloun')->call('setPoint', 32.3331, 35.7519);
        $this->app->terminate();
        $this->assertSame([$admin], array_keys($this->sent['no_delivery_price']));
        $this->assertStringContainsString('Ajloun', $this->sent['no_delivery_price'][$admin]['notification']['body']);
        $this->assertStringContainsString('Test Guest', $this->sent['no_delivery_price'][$admin]['notification']['body']);
        $this->assertQuiet('no_delivery_price', $admin);

        $checkout->call('setPoint', 29.532, 35.006);
        $this->app->terminate();
        $this->assertStringContainsString('29.4', $this->sent['no_delivery_price'][$admin]['notification']['body']);
    }

    private function assertQuiet(string $type, string $token): void
    {
        $this->assertSame(['florista_updates', 'default'], $this->channelAndSound($type, $token));
    }

    /**
     * @return array{string, string}
     */
    private function channelAndSound(string $type, string $token): array
    {
        $notification = $this->sent[$type][$token]['android']['notification'];

        return [$notification['channel_id'], $notification['sound']];
    }

    private function deviceOf(Permission $permission): string
    {
        return DeviceToken::factory()->for(User::factory()->allowedTo($permission)->create())->create()->token;
    }

    private function fakeFirebase(): void
    {
        $this->mock(FcmClient::class, function (MockInterface $fcm): void {
            $fcm->shouldReceive('enabled')->andReturn(true);
            $fcm->shouldReceive('send')->andReturnUsing(function (string $token, array $message): Response {
                $this->sent[$message['data']['type']][$token] = $message;

                return new Response(new PsrResponse(200));
            });
        });
    }
}
