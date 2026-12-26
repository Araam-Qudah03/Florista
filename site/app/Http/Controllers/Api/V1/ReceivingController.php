<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Shop\ShopStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The old "receiving orders" switch, kept for the APKs already installed: on is open, off is paused. Its answer keeps
 * the old "receiving" field and adds the full shop status. New apps use /settings/shop-status.
 */
class ReceivingController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json(ShopStatus::payload());
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate(['receiving' => ['required', 'boolean']]);

        ShopStatus::change(
            $data['receiving'] ? ShopStatus::OPEN : ShopStatus::PAUSED,
            null,
            null,
            $request->user(),
            'api',
        );

        return $this->show();
    }
}
