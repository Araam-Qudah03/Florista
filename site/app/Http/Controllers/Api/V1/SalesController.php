<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Shop\SalesReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Sales for today, 7 or 30 days: the web admin's report (App\Shop\SalesReport) without margins and customers, which
 * stay with the owner in the web admin.
 */
class SalesController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $days = (int) ($request->validate(['days' => ['nullable', Rule::in(['1', '7', '30', 1, 7, 30])]])['days'] ?? 1);
        $report = new SalesReport(today()->subDays($days - 1)->toDateString(), today()->toDateString());
        $summary = $report->summary();

        return response()->json([
            'days' => $days,
            'from' => $report->from->toDateString(),
            'until' => $report->until->toDateString(),
            'summary' => collect($summary)->only(['orders', 'sales', 'average', 'delivery_fees', 'points_discounts', 'points_used', 'cancelled']),
            'daily' => collect($report->daily())->map(fn (float $sales, string $day): array => ['date' => $day, 'sales' => $sales])->values(),
            'channels' => array_values($report->byChannel()),
            'products' => collect($report->topProducts())->map(fn (array $row): array => collect($row)->only(['name', 'qty', 'sales'])->all())->values(),
        ]);
    }
}
