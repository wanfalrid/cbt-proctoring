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
        // Halaman yang boleh dibuka peserta uji sudah dibatasi oleh RestrictParticipant
        if (! $request->user()?->isStudent() && ! $request->user()?->isParticipant()) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Halaman ini khusus mahasiswa.'], 403);
            }

            abort(403, 'Halaman ini khusus mahasiswa.');
        }

        return $next($request);
    }
}
