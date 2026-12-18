<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware to ensure user has supervisor role.
 */
class EnsureSupervisor
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || ! $request->user()->isSupervisor()) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Halaman ini khusus dosen.'], 403);
            }

            abort(403, 'Halaman ini khusus dosen.');
        }

        return $next($request);
    }
}
