<?php

namespace App\Shop;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * For older builds of the app, which ask for the admin's email and password before «لوحة الأدمن» and lock it after 10
 * minutes. The site itself no longer asks (BRIEF 8.20). The secret belongs to one sign-in (Sanctum token).
 */
final class AdminLock
{
    public const MINUTES = 10;

    public static function open(Request $request): string
    {
        $secret = Str::random(48);
        Cache::put(self::key($request), hash('sha256', $secret), now()->addMinutes(self::MINUTES));

        return $secret;
    }

    public static function close(Request $request): void
    {
        Cache::forget(self::key($request));
    }

    private static function key(Request $request): string
    {
        /** @var User $user */
        $user = $request->user();

        return "admin-unlock:{$user->id}:".hash('sha256', (string) $request->bearerToken()).':'.substr(hash('sha256', $user->password), 0, 12);
    }
}
