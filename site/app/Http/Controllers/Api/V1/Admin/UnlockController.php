<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Shop\AdminLock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Opens and locks «لوحة الأدمن» (App\Shop\AdminLock). Only the signed-in admin's own email and password open it.
 */
class UnlockController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'string', 'max:255'], 'password' => ['required', 'string', 'max:255']]);
        $user = $request->user();
        $key = 'admin-unlock:'.$user->id;

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => __('ops.login_throttled', ['s' => RateLimiter::availableIn($key)])])->status(429);
        }

        $rightPassword = Hash::check($data['password'], $user->password);

        if (! $rightPassword || mb_strtolower(trim($data['email'])) !== mb_strtolower($user->email)) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages(['email' => __('ops.login_failed')]);
        }

        RateLimiter::clear($key);

        return response()->json(['unlock' => AdminLock::open($request), 'minutes' => AdminLock::MINUTES], 201);
    }

    public function destroy(Request $request): Response
    {
        AdminLock::close($request);

        return response()->noContent();
    }
}
