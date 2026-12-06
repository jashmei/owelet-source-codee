<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Only admins may open the account-management pages. Everyone else gets a plain 404, as if it did not exist. */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user()?->isAdmin(), 404);

        return $next($request);
    }
}
