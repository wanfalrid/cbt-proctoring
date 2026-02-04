<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware to ensure user has student role.
 */
class EnsureStudent
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user() || !$request->user()->isStudent()) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Unauthorized. Student access required.'], 403);
            }
            
            abort(403, 'Unauthorized. Student access required.');
        }

        return $next($request);
    }
}
