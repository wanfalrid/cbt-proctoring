<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Area pengelolaan pembelajaran: dosen, serta admin yang memiliki akses penuh.
 */
class EnsureSupervisor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! ($user->isSupervisor() || $user->isAdmin())) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Halaman ini khusus dosen dan admin.'], 403);
            }

            abort(403, 'Halaman ini khusus dosen dan admin.');
        }

        return $next($request);
    }
}
