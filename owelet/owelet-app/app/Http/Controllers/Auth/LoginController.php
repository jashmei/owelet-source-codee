<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoginController extends Controller
{
    private const MAX_ATTEMPTS = 5;
    private const LOCK_SECONDS = 60;
    private const MAX_PER_IP   = 20;   // wrong tries from one device, whatever username is typed

    public function create(): View
    {
        return view('auth.login', [
            'googleReady'   => app(\App\Services\GoogleOAuth::class)->configured(),
            'passwordLogin' => (bool) config('accounts.password_login'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (!config('accounts.password_login')) {
            return redirect()->route('login')->with('login_error', 'Please sign in with Google.');
        }

        $username = trim((string) $request->input('username', ''));
        $password = (string) $request->input('password', '');
        $key      = Str::lower($username) . '|' . $request->ip();
        $ipKey    = 'login-ip|' . $request->ip();

        // After 5 wrong attempts the login is paused for 60 seconds.
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            return $this->fail($request, 'Too many failed attempts. Please wait '
                . RateLimiter::availableIn($key) . ' second(s) and try again.');
        }
        if (RateLimiter::tooManyAttempts($ipKey, self::MAX_PER_IP)) {
            return $this->fail($request, 'Too many failed attempts. Please wait '
                . RateLimiter::availableIn($ipKey) . ' second(s) and try again.');
        }

        if ($username === '' || $password === '') {
            return $this->fail($request, 'Please enter your username and password.');
        }

        // Only active accounts can log in (suspended and waiting accounts are refused).
        $credentials = ['username' => $username, 'password' => $password, 'status' => 'active'];

        if (!Auth::validate($credentials)) {
            RateLimiter::hit($key, self::LOCK_SECONDS);
            RateLimiter::hit($ipKey, self::LOCK_SECONDS);
            return $this->fail($request, 'Incorrect username or password.');
        }

        $user = User::where('username', $username)->where('status', 'active')->first();

        // "Stay signed in" (Settings > Security) is saved per user: when on, this device is remembered so the
        // owner does not have to log in again after being away. When off, every login is a normal one.
        Setting::flushCache();
        $remember = Tenant::run($user->id, fn () => Setting::value('auto_login') === '1');
        Setting::flushCache();

        Auth::login($user, $remember);

        RateLimiter::clear($key);
        $user->recordLogin($request);
        $request->session()->regenerate();
        $request->session()->put('last_activity', time());

        // Admins land on the Accounts page first; everyone else on the dashboard.
        return ($user->isAdmin() ? redirect()->route('admin.users') : redirect()->intended(route('dashboard')));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function fail(Request $request, string $message): RedirectResponse
    {
        return back()->withInput($request->only('username'))->with('login_error', $message);
    }
}
