<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin {
    /**
     * Handle an incoming request.
     */

    public function handle(Request $request, Closure $next): Response {
        if (!$request->user() || !$request->user()->isAdmin()) {
            abort(403, 'Unauthorized. Administrator privileges are required to access this area.');
        }

        return $next($request);
    }
}