<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureAccountActive
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();

        if ($user && !$user->isActive()) {
            $suspended = $user->status === 'suspended';

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with($suspended ? 'login_error' : 'notice',
                $suspended
                    ? 'This account has been suspended. Please contact the administrator.'
                    : 'Your account is waiting for the administrator to approve it.');
        }

        return $next($request);
    }
}
