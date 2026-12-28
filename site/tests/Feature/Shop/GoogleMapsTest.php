<?php

namespace Tests\Feature\Shop;

use App\Livewire\Checkout;
use App\Shop\DrivingDistance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class GoogleMapsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.google_maps' => ['browser_key' => 'test-browser', 'server_key' => 'test-server']]);
        Http::preventStrayRequests();
    }

    private function route(int $meters): void
    {
        Http::fake(['routes.googleapis.com/*' => Http::response(['routes' => [['distanceMeters' => $meters]]])]);
    }

    private function fill(Testable $page): Testable
    {
        return $page->set('address.building', '1')->set('address.street', 'Test')->set('address.apartment', '1')->set('address.floor', '1');
    }

    public function test_the_pin_is_measured_by_road_and_saved_with_the_address(): void
    {
        $this->route(7340);

        $this->fill(Livewire::test(Checkout::class))
            ->call('setPoint', 32.55, 35.85)->assertHasNoErrors()->assertSet('point.km', 7.34)
            ->call('saveAddress')->assertHasNoErrors()
            ->assertSet('savedAddress.km', 7.34)->assertSet('savedAddress.lat', 32.55)->assertSet('savedAddress.lng', 35.85);

        Http::assertSent(fn (Request $request): bool => $request->hasHeader('X-Goog-Api-Key', 'test-server')
            && $request['origin']['location']['latLng']['latitude'] === (float) config('shop.delivery.origin.lat')
            && $request['destination']['location']['latLng'] === ['latitude' => 32.55, 'longitude' => 35.85]);
    }

    public function test_a_distance_typed_by_the_browser_is_ignored(): void
    {
        $this->route(90000);

        $this->fill(Livewire::test(Checkout::class))->set('address.km', 1)
            ->call('setPoint', 32.0, 35.9)->call('saveAddress')->assertSet('savedAddress.km', 90.0);

        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::test(Checkout::class)->set('savedAddress', ['km' => 1]);
    }

    public function test_an_address_without_a_pin_is_not_saved(): void
    {
        $this->fill(Livewire::test(Checkout::class))->call('saveAddress')->assertHasErrors('point')->assertSet('savedAddress', null);
    }

    public function test_google_failing_or_finding_no_road_gives_a_message_and_no_fee(): void
    {
        Http::fake(['routes.googleapis.com/*' => Http::sequence()->push(['error' => ['status' => 'PERMISSION_DENIED']], 403)->push([])]);

        $page = Livewire::test(Checkout::class);
        $page->call('setPoint', 32.5, 35.8)->assertHasErrors('point')->assertSet('point', null);
        $page->call('setPoint', 32.5, 35.8)->assertHasErrors('point')->assertSet('point', null);
    }

    public function test_the_same_pin_is_asked_once(): void
    {
        $this->route(3000);

        app(DrivingDistance::class)->kmTo(32.5, 35.8);
        $this->assertSame(3.0, app(DrivingDistance::class)->kmTo(32.5, 35.8));
        Http::assertSentCount(1);
    }

    public function test_an_address_from_before_the_map_is_asked_again(): void
    {
        session(['checkout.address' => ['building' => '1', 'street' => 'Test', 'apartment' => '1', 'floor' => '1', 'directions' => '', 'km' => 4.0]]);

        Livewire::test(Checkout::class)->assertSet('savedAddress', null);
    }

    public function test_the_page_never_shows_the_server_key(): void
    {
        Livewire::test(Checkout::class)->assertSee('test-browser')->assertDontSee('test-server');
    }

    public function test_without_keys_or_the_demo_no_address_is_priced(): void
    {
        config(['services.google_maps' => ['browser_key' => null, 'server_key' => null], 'shop.delivery.demo_distance' => false]);

        $this->fill(Livewire::test(Checkout::class))->call('saveAddress')->assertHasErrors('point')->assertSet('savedAddress', null);
    }
}
