<?php

namespace App\Http\Controllers\Ops;

use App\Http\Controllers\Controller;
use App\Models\User;
use Database\Seeders\DevStaffSeeder;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Sign-in for the shop team. Accounts are created with `php artisan shop:staff`, which asks for the password at the
 * prompt. Local builds also have a one-tap dev sign-in to the seeded dev account, so nobody types a password while
 * the site is built; it does not exist outside the local environment.
 */
class AuthController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::user()?->isStaff()) {
            return redirect()->route('ops.board');
        }

        return view('ops.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $key = 'ops-login:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => __('ops.login_throttled', ['s' => RateLimiter::availableIn($key)])]);
        }

        if (! Auth::attempt($credentials + [fn (Builder $query) => $query->whereNotNull('role')->whereNull('disabled_at')], $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => __('ops.login_failed')]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended(route('ops.board'));
    }

    /**
     * Local builds only: sign in as the dev team account (DevStaffSeeder).
     */
    public function devLogin(Request $request): RedirectResponse
    {
        abort_unless(app()->environment('local'), 404);

        $user = User::where('email', DevStaffSeeder::EMAIL)->whereNotNull('role')->whereNull('disabled_at')->first();
        abort_unless($user, 404);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('ops.board'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('ops.login');
    }
}
