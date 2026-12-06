<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;

/** Applies the Regional Preferences time zone (Settings) to this request. Empty = the server default. */
class ApplyAppSettings
{
    public function handle(Request $request, Closure $next)
    {
        $tz = Setting::value('timezone');

        if ($tz !== '' && array_key_exists($tz, Setting::TIMEZONES)) {
            config(['app.timezone' => $tz]);
            date_default_timezone_set($tz);
        }

        return $next($request);
    }
}
