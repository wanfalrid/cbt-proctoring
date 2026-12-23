<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Akun peserta uji dibuat otomatis tanpa login, jadi hanya boleh menjalankan ujinya sendiri.
 * Semua halaman lain dialihkan ke halaman selesai.
 */
class RestrictParticipant
{
    private const ALLOWED = [
        'guided.*',
        'student.exams.take', 'student.exams.answer', 'student.exams.submit',
        'student.exams.step', 'student.exams.track', 'student.exams.status',
        'api.proctoring.*',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user?->isParticipant() || $request->routeIs(...self::ALLOWED)) {
            return $next($request);
        }
        if ($request->expectsJson()) {
            return response()->json(['error' => 'Akses peserta uji terbatas.'], 403);
        }

        $token = $user->examSessions()->latest('id')->first()?->exam?->guided_token;
        abort_unless($token, 403);

        return redirect()->route('guided.done', $token);
    }
}
