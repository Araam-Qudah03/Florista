<?php

namespace Tests\Feature\Shop;

use App\Shop\DeliveryPricing;
use App\Shop\DeliveryQuote;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DeliveryPricingTest extends TestCase
{
    /** @return array<string, array{float, float, float|null}> */
    public static function places(): array
    {
        return [
            'the shop, in Irbid' => [32.529470, 35.867269, 3.0],
            'Mafraq' => [32.343, 36.21, 3.0],
            'Amman' => [31.9539, 35.9106, 5.0],
            'west Amman' => [32.0230, 35.8450, 5.0],
            'Jerash, in no area' => [32.2770, 35.8960, null],
            'Zarqa, in no area' => [32.0728, 36.0880, null],
            'Aqaba, in no area' => [29.5320, 35.0060, null],
        ];
    }

    #[DataProvider('places')]
    public function test_the_fee_is_the_areas_whatever_the_distance(float $lat, float $lng, ?float $fee): void
    {
        foreach ([1, 48, 400] as $km) {
            $quote = DeliveryQuote::for('normal', ['km' => $km, 'lat' => $lat, 'lng' => $lng]);

            $this->assertSame([$fee, $fee !== null], [$quote->fee, $quote->available()]);
        }
    }

    public function test_the_demo_slider_without_a_pin_takes_the_area_at_that_distance(): void
    {
        $pricing = app(DeliveryPricing::class);

        $this->assertSame([3.0, 3.0, 5.0, null, null], array_map(fn (float $km): ?float => $pricing->feeForAddress(['km' => $km]), [4.0, 40.0, 60.0, 151.0, -1.0]));
    }

    public function test_no_price_or_condition_shows_before_the_place_is_known(): void
    {
        $this->get('/home')->assertOk()->assertSee(__('shop.ch_delivery_l'))->assertDontSee('أسعار التوصيل')->assertDontSee('كم من المحل');
    }
}
