<?php

namespace Tests\Feature\Shop;

use App\Shop\DeliveryPricing;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DeliveryPricingTest extends TestCase
{
    /**
     * The shop's bands on Baianati Platform (source/admin-audit.md): 0–6 km 2 JOD, 6–10 km 3 JOD, 10–150 km 5 JOD.
     * A boundary distance belongs to the lower band.
     *
     * @return array<string, array{float, float|null}>
     */
    public static function distances(): array
    {
        return [
            'at the shop' => [0, 2.0],
            'inside the first band' => [3.4, 2.0],
            'first boundary' => [6, 2.0],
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
        $this->assertSame(2.0, $pricing->lowestFee());
        $this->assertCount(3, $pricing->bands());
    }
}
