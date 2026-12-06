<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (!config('accounts.password_login')) {
            return redirect()->route('login')->with('login_error', 'Please sign in with Google.');
        }

        return view('auth.register', [
            'googleReady' => app(\App\Services\GoogleOAuth::class)->configured(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (!config('accounts.password_login')) {
            return redirect()->route('login')->with('login_error', 'Please sign in with Google.');
        }

        $request->merge([
            'name'     => trim((string) $request->input('name', '')),
            'username' => trim((string) $request->input('username', '')),
            'email'    => Str::lower(trim((string) $request->input('email', ''))),
        ]);

        $data = $request->validate([
            'name'     => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[A-Za-z0-9_.-]+$/', 'unique:users,username'],
            'email'    => ['required', 'email:rfc', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
        ], [
            'name.required'      => 'Please enter your full name.',
            'username.required'  => 'Please choose a username.',
            'username.min'       => 'The username must be at least 3 characters.',
            'username.regex'     => 'The username can only use letters, numbers, dots, dashes and underscores.',
            'username.unique'    => 'That username is already taken. Please choose another.',
            'email.required'     => 'Please enter your email address.',
            'email.email'        => 'Please enter a valid email address.',
            'email.unique'       => 'An account with that email already exists. Try logging in.',
            'password.required'  => 'Please enter a password.',
            'password.min'       => 'The password must be at least 8 characters.',
            'password.max'       => 'The password must be 72 characters or fewer.',
            'password.confirmed' => 'The password and its confirmation do not match.',
        ]);

        // Admin emails must sign in with Google, so nobody can claim an admin address before the real owner.
        if (in_array($data['email'], config('accounts.admin_emails', []), true)) {
            return back()->withInput($request->only('name', 'username', 'email'))
                ->withErrors(['email' => 'This email is reserved. Please use "Continue with Google" to sign in with it.']);
        }

        $allowed = config('accounts.allowed_domains', []);
        if ($allowed !== [] && !in_array(Str::after($data['email'], '@'), $allowed, true)) {
            return back()->withInput($request->only('name', 'username', 'email'))
                ->withErrors(['email' => 'Sign-ups are limited to approved email domains. Please use your business email.']);
        }

        $approval = (bool) config('accounts.require_approval');

        $user = new User();
        $user->fill([
            'name'     => $data['name'],
            'username' => $data['username'],
            'email'    => $data['email'],
            'password' => $data['password'],   // hashed by the model cast
        ]);
        // Role and status are never taken from the request.
        $user->forceFill([
            'role'   => User::ROLE_USER,
            'status' => $approval ? User::STATUS_PENDING : User::STATUS_ACTIVE,
        ])->save();

        // Tell the admins on their phones (an account request when approval is needed, otherwise a new account).
        app(\App\Services\Push\PushNotifier::class)->queueNewAccount($user, $approval, 'username');

        if ($approval) {
            return redirect()->route('login')->with('notice',
                'Thanks for signing up! Your account is waiting for the administrator to approve it. You can log in once it is approved.');
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('last_activity', time());
        $user->recordLogin($request);

        return redirect()->route('dashboard');
    }
}
