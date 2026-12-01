<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Drop the session lock early on API requests so a save does not block the next page load.
 * Must run after auth middleware has already read the session.
 */
class ReleaseSessionLock
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->hasSession()) {
            $request->session()->save();
        }

        return $next($request);
    }
}
