<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** The owner is logged out after a period without activity: 30 minutes unless changed in Settings > Security. */
class EnforceIdleTimeout
{
    public const IDLE_LIMIT_SECONDS = 1800;

    /** Idle limit in seconds. Never longer than the session itself lasts, because the session would end first. */
    public static function limitSeconds(): int
    {
        $minutes = (int) Setting::value('idle_timeout_minutes');
        $minutes = $minutes > 0 ? $minutes : (int) (self::IDLE_LIMIT_SECONDS / 60);

        return max(1, min($minutes, max(1, (int) config('session.lifetime', 30)))) * 60;
    }

    public function handle(Request $request, Closure $next)
    {
        if (Auth::check()) {
            $last = $request->session()->get('last_activity');

            // "Stay signed in" is on: being away is fine, the owner is not logged out for inactivity.
            if (Setting::value('auto_login') === '1') {
                $request->session()->put('last_activity', time());

                return $next($request);
            }

            if ($last !== null && (time() - $last) > self::limitSeconds()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                $request->session()->flash('notice', 'You were logged out because of inactivity. Please log in again.');

                return redirect()->route('login');
            }

            $request->session()->put('last_activity', time());
        }

        return $next($request);
    }
}
