<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AdminLoginLink;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The owner's app asks for a one-time link into the web admin. The link is never the API token.
 */
class AdminLoginLinkController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        ['secret' => $secret, 'link' => $link] = AdminLoginLink::issueFor($request->user());

        return response()->json([
            'url' => route('admin.app-login', ['token' => $secret]),
            'expires_at' => $link->expiresAt()->toIso8601String(),
            'expires_in' => AdminLoginLink::LIFETIME_SECONDS,
        ], 201);
    }
}
