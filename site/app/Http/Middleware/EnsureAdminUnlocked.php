<?php

namespace App\Http\Middleware;

use App\Shop\AdminLock;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Accounts, permissions and the change log need the admin's password again (App\Shop\AdminLock). 423 means locked:
 * the app asks for it and tries again.
 */
class EnsureAdminUnlocked
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! AdminLock::passes($request)) {
            return response()->json(['message' => __('admin.locked'), 'code' => 'admin_locked'], 423);
        }

        return $next($request);
    }
}
