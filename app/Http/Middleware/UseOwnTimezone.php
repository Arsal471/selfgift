<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * "Today" is the day where the signed-in person is, so their gifts open at their own midnight.
 */
class UseOwnTimezone
{
    public function handle(Request $request, Closure $next): Response
    {
        date_default_timezone_set($request->user()?->zone() ?? config('app.timezone'));

        return $next($request);
    }
}
