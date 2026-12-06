<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;

/** Settings are cached for the length of one request only. */
class ResetRequestCaches
{
    public function handle(Request $request, Closure $next)
    {
        Setting::flushCache();

        return $next($request);
    }
}
