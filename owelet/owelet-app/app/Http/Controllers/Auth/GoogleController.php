<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use App\Services\GoogleOAuth;
use App\Support\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class GoogleController extends Controller
{
    public function __construct(private readonly GoogleOAuth $google)
    {
    }

    public function redirect(Request $request): RedirectResponse
    {
        return $this->start($request, false);
    }

    public function connect(Request $request): RedirectResponse
    {
        return $this->start($request, true);
    }

    public function unlink(Request $request): RedirectResponse
    {
        $user = $request->user();
        $back = fn (string $type, string $msg) => redirect()->to(route('settings.index') . '#security')->with($type, $msg);

        if ($user->google_id === null) {
            return $back('error', 'No Google account is connected.');
        }

        if (!$user->hasPassword() || (string) $user->username === '' || !config('accounts.password_login')) {
            return $back('error', 'This account signs in only with Google, so it cannot be unbound or you would be locked out. Use "Change Google account" to switch to a different Google account instead.');
        }

        $key = 'google-unlink|' . $user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return $back('error', 'Too many tries. Please wait ' . RateLimiter::availableIn($key) . ' second(s) and try again.');
        }

        $password = (string) $request->input('password', '');
        if ($password === '' || !Hash::check($password, (string) $user->password)) {
            RateLimiter::hit($key, 60);
            return $back('error', 'Your Owelet password is not correct, so Google was not unbound.');
        }
        RateLimiter::clear($key);

        $user->forceFill(['google_id' => null, 'avatar' => null])->save();

        return $back('success', 'Google account unbound. You can now connect a different one, or keep signing in with your username and password.');
    }

    private function start(Request $request, bool $linking): RedirectResponse
    {
        if (!$this->google->configured()) {
            return $this->fail($linking, 'Google sign-in is not set up yet. Ask the administrator to add the Google keys.');
        }

        $state = Str::random(40);
        $nonce = Str::random(40);
        $request->session()->put('google_oauth', ['state' => $state, 'nonce' => $nonce, 'linking' => $linking]);

        return redirect()->away($this->google->authUrl($state, $nonce));
    }

    public function callback(Request $request): RedirectResponse
    {
        $saved = $request->session()->pull('google_oauth');
        $linking = (bool) ($saved['linking'] ?? false);

        if (!is_array($saved) || !hash_equals((string) $saved['state'], (string) $request->query('state', ''))) {
            return $this->fail($linking, 'That sign-in link expired. Please try again.');
        }
        if ($request->query('error') || !$request->query('code')) {
            return $this->fail($linking, 'Google sign-in was cancelled.');
        }

        try {
            $profile = $this->google->profileFromCode((string) $request->query('code'), (string) $saved['nonce']);
        } catch (\RuntimeException $e) {
            return $this->fail($linking, $e->getMessage());
        }

        return $linking ? $this->link($request, $profile) : $this->signIn($request, $profile);
    }

    /* ---------------- sign in / sign up ---------------- */

    private function signIn(Request $request, array $profile): RedirectResponse
    {
        $email   = $profile['email'];
        $isAdmin = in_array($email, config('accounts.admin_emails', []), true);

        $isNew = false;

        $user = User::where('google_id', $profile['sub'])->first()
            ?? User::whereRaw('LOWER(email) = ?', [$email])->first();

        if ($user === null) {
            if (!$isAdmin && !$this->domainAllowed($email)) {
                return $this->fail(false, 'Sign-ups are limited to approved email domains. Please use your business email.');
            }

            $isNew = true;
            $user = new User();
            $user->forceFill([
                'name'              => $profile['name'] !== '' ? $profile['name'] : Str::before($email, '@'),
                'email'             => $email,
                'google_id'         => $profile['sub'],
                'avatar'            => $profile['picture'] ?: null,
                'email_verified_at' => now(),
                'role'              => $isAdmin ? User::ROLE_ADMIN : User::ROLE_USER,
                'status'            => User::STATUS_ACTIVE,
            ]);
            if (User::hasSeenFlag()) {
                $user->forceFill(['is_seen_by_admin' => $isAdmin]);   // new people start as "not seen"; admins do not notify themselves
            }
            $user->save();

            if (!$isAdmin) {
                app(\App\Services\Push\PushNotifier::class)->queueNewAccount($user, false, 'Google');
            }
        } else {
            // A username + password sign-up never proved it owns its email. If Google now proves it, the
            // person who really owns the address takes over, so any password set at sign-up is removed.
            if ($user->email_verified_at === null && $user->google_id === null && !$user->isAdmin()) {
                User::whereKey($user->id)->update(['password' => null]);
                $user->password = null;
            }

            $user->forceFill([
                'google_id'         => $user->google_id ?: $profile['sub'],
                'avatar'            => $profile['picture'] ?: $user->avatar,
                'email_verified_at' => $user->email_verified_at ?: now(),
            ]);
            if ($isAdmin && !$user->isAdmin()) {
                $user->forceFill(['role' => User::ROLE_ADMIN, 'status' => User::STATUS_ACTIVE]);
            }
            $user->save();
        }

        if ($user->status === User::STATUS_SUSPENDED) {
            return $this->fail(false, 'This account has been suspended. Please contact the administrator.');
        }
        if ($user->status === User::STATUS_PENDING) {
            return redirect()->route('login')->with('notice',
                'Thanks for signing up! Your account is waiting for the administrator to approve it. You can sign in once it is approved.');
        }

        // "Stay signed in" is a per-user setting; read this user's value before logging them in.
        Setting::flushCache();
        $remember = Tenant::run($user->id, fn () => Setting::value('auto_login') === '1');
        Setting::flushCache();

        Auth::login($user, $remember);
        $request->session()->regenerate();
        $request->session()->put('last_activity', time());

        $user->recordLogin($request);

        // Admins land on the Accounts page first; everyone else on the dashboard.
        if ($isNew && !$user->isAdmin()) {
            return redirect()->route('dashboard');   // first Google login: straight into their own dashboard
        }

        return ($user->isAdmin() ? redirect()->route('admin.users') : redirect()->intended(route('dashboard')));
    }

    /* ---------------- connect Google to the account that is logged in ---------------- */

    private function link(Request $request, array $profile): RedirectResponse
    {
        $user = $request->user();
        if (!$user) {
            return $this->fail(false, 'Please log in first, then connect Google.');
        }

        $taken = User::where('id', '!=', $user->id)
            ->where(fn ($q) => $q->where('google_id', $profile['sub'])->orWhereRaw('LOWER(email) = ?', [$profile['email']]))
            ->exists();
        if ($taken) {
            return $this->fail(true, 'That Google account is already used by another Owelet account.');
        }

        $user->forceFill([
            'google_id'         => $profile['sub'],
            'email'             => $profile['email'],
            'avatar'            => $profile['picture'] ?: $user->avatar,
            'email_verified_at' => $user->email_verified_at ?: now(),
        ])->save();

        return redirect()->to(route('settings.index') . '#security')
            ->with('success', 'Google account ' . $profile['email'] . ' is connected. You can now sign in with Google.');
    }

    /* ---------------- helpers ---------------- */

    private function domainAllowed(string $email): bool
    {
        $allowed = config('accounts.allowed_domains', []);

        return $allowed === [] || in_array(Str::after($email, '@'), $allowed, true);
    }

    private function fail(bool $linking, string $message): RedirectResponse
    {
        return $linking
            ? redirect()->to(route('settings.index') . '#security')->with('error', $message)
            : redirect()->route('login')->with('login_error', $message);
    }
}
