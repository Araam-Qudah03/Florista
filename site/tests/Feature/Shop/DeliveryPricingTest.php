<?php

namespace Tests\Feature\Shop;

use App\Shop\DeliveryPricing;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DeliveryPricingTest extends TestCase
{
    /**
     * The shop's prices (docs/BRIEF.md 8.22): inside Irbid (up to 10 km) 3 JOD, farther, as Amman, 5 JOD up to 150 km.
     * A boundary distance belongs to the lower band.
     *
     * @return array<string, array{float, float|null}>
     */
    public static function distances(): array
    {
        return [
            'at the shop' => [0, 3.0],
            'inside the first band' => [3.4, 3.0],
            'first boundary' => [6, 3.0],
            'just past it' => [6.01, 3.0],
            '8 km' => [8, 3.0],
            'second boundary' => [10, 3.0],
            'just past the second' => [10.01, 5.0],
            '40 km' => [40, 5.0],
            'the last km' => [150, 5.0],
            'past the limit' => [150.01, null],
            'far away' => [400, null],
            'a negative distance' => [-1, null],
        ];
    }

    #[DataProvider('distances')]
    public function test_the_fee_follows_the_distance_bands(float $km, ?float $fee): void
    {
        $pricing = app(DeliveryPricing::class);

        $this->assertSame($fee, $pricing->feeFor($km));
        $this->assertSame($fee !== null, $pricing->isDeliverable($km));
    }

    public function test_the_limits_come_from_the_bands(): void
    {
        $pricing = app(DeliveryPricing::class);

        $this->assertSame(150.0, $pricing->maxDistance());
        $this->assertSame(3.0, $pricing->lowestFee());
        $this->assertCount(2, $pricing->bands());
    }

    public function test_customers_read_the_prices_by_area_name(): void
    {
        $this->get('/home')->assertOk()->assertSeeInOrder([__('checkout.list_h'), 'داخل إربد', '3.00', 'عمان', '5.00', 'المفرق', '3.00', __('checkout.list_note')]);

        app()->setLocale('en');
        $this->assertSame(['Inside Irbid', 'Amman', 'Mafraq'], array_column(app(DeliveryPricing::class)->priceList(), 'label'));
        app()->setLocale('ar');

        // A band the owner gave no name is told by its distance
        config(['shop.delivery.bands' => [['from' => 0, 'to' => 7.5, 'fee' => 2], ['from' => 7.5, 'to' => 60, 'fee' => 6]]]);
        $this->assertSame(['حتى 7.5 كم من المحل', 'من 7.5 إلى 60 كم', 'المفرق'], array_column(app(DeliveryPricing::class)->priceList(), 'label'));
    }

    public function test_the_list_is_hidden_when_delivery_is_off(): void
    {
        config(['shop.delivery.enabled' => false]);

        $this->get('/home')->assertOk()->assertDontSee(__('checkout.list_h'));
    }
}
