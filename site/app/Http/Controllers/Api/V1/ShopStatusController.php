<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Shop\ShopStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The shop status: open, busy (with extra preparation minutes and an optional end) or paused. Owner and staff alike.
 */
class ShopStatusController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json(ShopStatus::payload());
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'string', Rule::in(ShopStatus::STATUSES)],
            'extra_minutes' => ['required_if:status,'.ShopStatus::BUSY, 'nullable', 'integer', Rule::in(ShopStatus::EXTRA_MINUTES)],
            'duration_minutes' => ['present_if:status,'.ShopStatus::BUSY, 'nullable', 'integer', Rule::in(ShopStatus::DURATION_MINUTES)],
        ]);

        ShopStatus::change(
            $data['status'],
            $data['extra_minutes'] ?? null,
            $data['duration_minutes'] ?? null,
            $request->user(),
            'api',
        );

        return $this->show();
    }
}
