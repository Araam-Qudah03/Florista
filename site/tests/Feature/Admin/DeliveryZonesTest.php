<?php

namespace Tests\Feature\Admin;

use App\Filament\Pages\Settings\DeliverySettings;
use App\Livewire\Checkout;
use App\Models\User;
use App\Shop\DeliveryPricing;
use App\Shop\ShopSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class DeliveryZonesTest extends TestCase
{
    use RefreshDatabase;

    private const AJLOUN = ['places' => [[
        'location' => ['latitude' => 32.33256, 'longitude' => 35.751742],
        'viewport' => ['low' => ['latitude' => 32.304, 'longitude' => 35.7077], 'high' => ['latitude' => 32.379, 'longitude' => 35.8262]],
    ]]];

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.google_maps' => ['browser_key' => 'test-browser', 'server_key' => 'test-server']]);
        Http::preventStrayRequests();
    }

    private function add(string $name, float $fee): Testable
    {
        $page = Livewire::actingAs(User::factory()->owner()->create())->test(DeliverySettings::class);
        $page->set('data.delivery.zones.new', ['name' => null, 'fee' => $fee, 'radius_km' => 3, 'lat' => null, 'lng' => null]);

        return $page->set('data.delivery.zones.new.name', $name);
    }

    public function test_an_address_in_no_area_gets_a_message_until_the_owner_adds_it(): void
    {
        Http::fake(['routes.googleapis.com/*' => Http::response(['routes' => [['distanceMeters' => 29400]]])]);

        $checkout = Livewire::test(Checkout::class)->call('setPoint', 32.335, 35.75);
        $this->assertSame(__('checkout.out_range'), $checkout->instance()->draftQuotes()['normal']->problem);
    }

    public function test_the_owner_adds_an_area_by_name_and_the_customer_pays_its_price(): void
    {
        Http::fake([
            'places.googleapis.com/*' => Http::response(self::AJLOUN),
            'routes.googleapis.com/*' => Http::response(['routes' => [['distanceMeters' => 29400]]]),
        ]);

        $this->add('عجلون', 4)->assertSet('data.delivery.zones.new.lat', 32.33256)->call('save')->assertHasNoErrors();

        $this->assertSame(['إربد', 'عمان', 'المفرق', 'عجلون'], array_column(ShopSettings::get('delivery.zones'), 'name'));
        $checkout = Livewire::test(Checkout::class)->call('setPoint', 32.335, 35.75);
        $this->assertSame(4.0, $checkout->instance()->draftQuotes()['normal']->fee);
    }

    public function test_an_area_that_is_not_on_the_map_is_not_saved(): void
    {
        Http::fake(['places.googleapis.com/*' => Http::response([])]);

        $this->add('xyz', 4)->assertNotified()->call('save')->assertHasErrors('data.delivery.zones');

        $this->assertNull(ShopSettings::get('delivery.zones'));
    }

    public function test_the_same_area_twice_is_refused(): void
    {
        Http::fake(['places.googleapis.com/*' => Http::response(self::AJLOUN)]);

        $this->add('المفرق', 4)->call('save')->assertHasErrors('data.delivery.zones');
    }

    public function test_the_smaller_area_wins_inside_a_bigger_one(): void
    {
        config(['shop.delivery.zones' => [
            ['name' => 'big', 'lat' => 32.0, 'lng' => 36.0, 'radius_km' => 30, 'fee' => 6],
            ['name' => 'small', 'lat' => 32.0, 'lng' => 36.0, 'radius_km' => 2, 'fee' => 1.5],
        ]]);

        $this->assertSame(1.5, app(DeliveryPricing::class)->feeForAddress(['km' => 5, 'lat' => 32.001, 'lng' => 36.0]));
        $this->assertSame(6.0, app(DeliveryPricing::class)->feeForAddress(['km' => 5, 'lat' => 32.1, 'lng' => 36.0]));
    }

    public function test_only_an_admin_opens_the_prices(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/settings/delivery')->assertForbidden();
    }
}
