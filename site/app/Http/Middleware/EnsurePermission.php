<?php

namespace App\Http\Middleware;

use App\Enums\Permission;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * "permission:orders.view": the account is active and has this permission (the owner has all). Several names mean
 * any one of them.
 */
class EnsurePermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();
        $allowed = $user && array_filter($permissions, fn (string $name): bool => $user->allows(Permission::from($name))) !== [];

        abort_unless($allowed, 403, __('admin.no_permission'));

        return $next($request);
    }
}
