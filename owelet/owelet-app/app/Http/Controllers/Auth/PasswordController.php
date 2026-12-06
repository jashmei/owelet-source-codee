<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

/** Phase 4 – the owner can change their own password (needs the current one). */
class PasswordController extends Controller
{
    private const MAX_ATTEMPTS = 5;
    private const LOCK_SECONDS = 60;

    public function edit(): View|RedirectResponse
    {
        if (!auth()->user()->hasPassword()) {
            return redirect()->to(route('settings.index') . '#security')
                ->with('error', 'You sign in with Google, so there is no Owelet password to change.');
        }

        return redirect()->to(route('account.profile') . '#security');
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (!$user->hasPassword()) {
            return redirect()->route('settings.index')->with('error', 'You sign in with Google, so there is no Owelet password to change.');
        }
        $key  = 'password-change|' . $user->id;

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            return back()->withErrors(['current_password' =>
                'Too many tries. Please wait ' . RateLimiter::availableIn($key) . ' second(s) and try again.']);
        }

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password'         => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
        ], [
            'current_password.required' => 'Please enter your current password.',
            'password.required'         => 'Please enter a new password.',
            'password.min'              => 'The new password must be at least 8 characters.',
            'password.max'              => 'The new password must be 72 characters or fewer.',
            'password.confirmed'        => 'The new password and its confirmation do not match.',
        ]);

        if (!Hash::check($data['current_password'], $user->password)) {
            RateLimiter::hit($key, self::LOCK_SECONDS);
            return back()->withErrors(['current_password' => 'Your current password is not correct.']);
        }

        if (Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['password' => 'Please choose a password that is different from the current one.']);
        }

        RateLimiter::clear($key);

        $user->password = $data['password'];   // hashed by the model cast
        $user->save();

        // New session id after a credential change.
        $request->session()->regenerate();

        return redirect()->to(route('account.profile') . '#security')->with('success', 'Your password was changed.');
    }
}
