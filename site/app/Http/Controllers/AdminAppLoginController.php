<?php

namespace App\Http\Controllers;

use App\Models\AdminLoginLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Opens a web session for the owner who asked for the link in the dashboard app, then sends them to /admin.
 * "?to=" opens one of the settings pages or the user guide instead; any other value is ignored.
 * A link works once, for 60 seconds. Anything else goes to the normal admin sign-in page.
 */
class AdminAppLoginController extends Controller
{
    /** The pages the app's admin menu opens directly. */
    private const PAGES = ['settings/delivery', 'settings/loyalty', 'settings/payments', 'settings/bookings', 'settings/storefront', 'settings/home', 'settings/texts', 'guide'];

    public const IN_APP = 'admin.in_app';

    public function __invoke(Request $request, string $token): RedirectResponse
    {
        $loggedIn = DB::transaction(function () use ($token): bool {
            $link = AdminLoginLink::query()
                ->where('token_hash', AdminLoginLink::hashOf($token))
                ->lockForUpdate()
                ->first();

            if (! $link || ! $link->isUsable() || ! $link->user?->isOwner()) {
                return false;
            }

            $link->forceFill(['used_at' => now()])->save();

            Auth::guard('web')->login($link->user);

            return true;
        });

        if (! $loggedIn) {
            return redirect()->route('filament.admin.auth.login');
        }

        request()->session()->regenerate();

        $page = $request->query('to');
        $known = in_array($page, self::PAGES, true);
        // Opened inside the app: the page shows without the panel's menu (AdminPanelProvider)
        session([self::IN_APP => $known]);

        return redirect($known ? '/admin/'.$page : '/admin');
    }
}
