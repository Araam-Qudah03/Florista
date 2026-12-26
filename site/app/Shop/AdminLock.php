<?php

namespace App\Shop;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * The app's «لوحة الأدمن» opens only after the admin types their email and password again, and locks after 10 minutes
 * without use. The secret belongs to one sign-in (Sanctum token) and only its hash is kept.
 */
final class AdminLock
{
    public const MINUTES = 10;

    public const HEADER = 'X-Admin-Unlock';

    public static function open(Request $request): string
    {
        $secret = Str::random(48);
        Cache::put(self::key($request), hash('sha256', $secret), now()->addMinutes(self::MINUTES));

        return $secret;
    }

    /** True while open; every use starts the 10 minutes again. */
    public static function passes(Request $request): bool
    {
        $hash = Cache::get(self::key($request));
        $secret = (string) $request->header(self::HEADER);

        if (! is_string($hash) || $secret === '' || ! hash_equals($hash, hash('sha256', $secret))) {
            return false;
        }

        Cache::put(self::key($request), $hash, now()->addMinutes(self::MINUTES));

        return true;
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
