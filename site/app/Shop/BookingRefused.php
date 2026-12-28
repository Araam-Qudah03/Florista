<?php

namespace App\Shop;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * A booking that cannot be made or moved; the message is ready to show.
 */
final class BookingRefused extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct(__('booking.refused.'.$reason));
    }

    /** Refusals are ordinary answers, not errors to log. */
    public function report(): bool
    {
        return true;
    }

    public function render(Request $request): JsonResponse|false
    {
        return $request->expectsJson() || $request->is('api/*')
            ? response()->json(['message' => $this->getMessage(), 'reason' => $this->reason], $this->reason === 'stale' ? 409 : 422)
            : false;
    }
}
