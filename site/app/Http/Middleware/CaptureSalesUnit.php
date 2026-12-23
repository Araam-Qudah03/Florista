<?php

namespace App\Http\Middleware;

use App\Shop\TableSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * QR links carry ?table=…&source=qr on any page. Scanning one starts (or restarts) the table session; a value that
 * matches no active sales unit is ignored.
 */
class CaptureSalesUnit
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && $request->filled('table')) {
            if (TableSession::start($request->query('table'), $request->query('source'))) {
                $request->session()->forget('qr_popup_seen');
            }
        }

        return $next($request);
    }
}
