<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\ExamSession;
use App\Models\TestParticipant;
use App\Models\User;
use App\Support\GuidedTest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Pintu masuk uji terpandu lewat link, tanpa login.
 *
 * Halaman ujian dan API pengawasan membutuhkan pemilik sesi, jadi di balik layar dibuat akun
 * berperan "participant" dengan kata sandi acak. Akun itu dibatasi oleh RestrictParticipant.
 */
class GuidedEntryController extends Controller
{
    public function show(Request $request, string $token): View
    {
        $exam = $this->exam($token);
        $user = Auth::user();

        return view('guided.entry', [
            'exam' => $exam,
            'trial' => $request->boolean('coba'),
            'blockedBy' => $user && ! $user->isParticipant() ? $user : null,
            'running' => $this->running($exam),
        ]);
    }

    public function start(Request $request, string $token): RedirectResponse
    {
        $exam = $this->exam($token);
        abort_unless($exam->isAvailable(), 403, 'Pengujian ini sudah ditutup.');
        if (Auth::check() && ! Auth::user()->isParticipant()) {
            return back();
        }

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'nullable|email|max:255',
            'laptop' => 'required|string|max:100',
            'glasses' => 'required|in:0,1',
            'lighting' => 'required|in:terang,redup',
            'distance' => 'required|in:dekat,normal,jauh',
            'helper' => 'required|in:teman,foto',
            'consent_voluntary' => 'accepted',
            'consent_data' => 'accepted',
            'consent_stop' => 'accepted',
        ], [
            'consent_voluntary.accepted' => 'Centang persetujuan ini untuk melanjutkan.',
            'consent_data.accepted' => 'Centang persetujuan ini untuk melanjutkan.',
            'consent_stop.accepted' => 'Centang persetujuan ini untuk melanjutkan.',
        ], ['name' => 'nama', 'laptop' => 'laptop', 'glasses' => 'kacamata', 'lighting' => 'pencahayaan', 'distance' => 'jarak duduk', 'helper' => 'wajah kedua']);

        $trial = $request->boolean('coba');
        // Peserta sebelumnya di peramban ini yang belum selesai ditutup agar tidak tercampur
        $this->running($exam)?->update(['status' => 'abandoned', 'ended_at' => now()]);

        $session = DB::transaction(function () use ($exam, $data, $trial, $request) {
            $code = $this->nextCode($exam, $trial ? 'UC' : 'P');
            $user = User::create([
                'name' => $code,
                'email' => 'peserta-'.Str::lower(Str::random(20)).'@uji.invalid',
                'password' => Str::random(40),
                'role' => 'participant',
            ]);
            $info = [
                'code' => $code,
                'laptop' => $data['laptop'],
                'glasses' => $data['glasses'] === '1',
                'lighting' => $data['lighting'],
                'distance' => $data['distance'],
                'helper' => $data['helper'],
            ];
            if ($trial) {
                $info['excluded'] = 'Uji coba';
            }
            $session = ExamSession::create([
                'exam_id' => $exam->id,
                'user_id' => $user->id,
                'started_at' => now(),
                'status' => 'in_progress',
                'consent_given' => true,
                'camera_granted' => $request->boolean('camera_granted'),
                'user_agent' => $request->userAgent(), // alamat IP sengaja tidak disimpan
                'answers' => [],
                'test_info' => $info,
            ]);
            TestParticipant::create([
                'exam_id' => $exam->id,
                'exam_session_id' => $session->id,
                'code' => $code,
                'name' => $data['name'],
                'email' => $data['email'] ?? null,
                'consented_at' => now(),
            ]);

            return $session;
        }, 3);

        Auth::login($session->user);
        $request->session()->regenerate();

        return redirect()->route('student.exams.take', $session);
    }

    /**
     * Halaman terima kasih. Akun sementara dikeluarkan agar peramban siap untuk peserta berikutnya.
     */
    public function done(Request $request, string $token): View|RedirectResponse
    {
        $exam = $this->exam($token);
        $user = Auth::user();
        if ($running = $this->running($exam)) {
            return redirect()->route('student.exams.take', $running);
        }
        // Tanyakan dulu gerakan mana yang benar-benar dilakukan
        if ($unreported = $this->unreported($exam)) {
            return view('guided.report', ['exam' => $exam, 'session' => $unreported]);
        }
        $code = $user?->isParticipant() ? $user->name : $request->session()->get('guided_code');
        if ($user?->isParticipant()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->put('guided_code', $code);
        }

        return view('guided.done', compact('exam', 'code'));
    }

    /**
     * Simpan pengakuan peserta. Gerakan yang diakui tidak dilakukan otomatis tidak dihitung,
     * apa pun hasil deteksinya, supaya aturannya sama untuk semua peserta.
     */
    public function report(Request $request, string $token): RedirectResponse
    {
        $exam = $this->exam($token);
        if ($session = $this->unreported($exam)) {
            $rules = collect(GuidedTest::gestureKeys())->mapWithKeys(fn ($key) => ["done.$key" => 'required|in:0,1'])->all();
            $data = $request->validate($rules, ['done.*.required' => 'Pilih Ya atau Tidak.']);
            foreach ($session->guidedSteps as $step) {
                if (! isset($data['done'][$step->step_key])) {
                    continue;
                }
                $done = $data['done'][$step->step_key] === '1';
                $step->update(['self_report' => $done] + ($done ? [] : ['is_valid' => false, 'invalid_reason' => GuidedTest::NOT_DONE]));
            }
        }

        return redirect()->route('guided.done', $token);
    }

    /**
     * Sesi peserta ini yang sudah selesai lengkap tetapi belum ditanya.
     */
    private function unreported(Exam $exam): ?ExamSession
    {
        $user = Auth::user();
        if (! $user?->isParticipant()) {
            return null;
        }
        $session = $user->examSessions()->where('exam_id', $exam->id)->with('guidedSteps')->latest('id')->first();

        return $session && GuidedTest::isComplete($session) && $session->guidedSteps->whereNotNull('self_report')->isEmpty() ? $session : null;
    }

    private function exam(string $token): Exam
    {
        return Exam::where('guided_token', $token)->where('is_guided_test', true)->firstOrFail();
    }

    private function running(Exam $exam): ?ExamSession
    {
        $user = Auth::user();

        return $user?->isParticipant()
            ? $user->examSessions()->where('exam_id', $exam->id)->where('status', 'in_progress')->latest('id')->first()
            : null;
    }

    private function nextCode(Exam $exam, string $prefix): string
    {
        // Kunci baris ujian agar dua laptop yang mulai bersamaan tidak mendapat kode sama
        Exam::whereKey($exam->id)->lockForUpdate()->first();
        $last = TestParticipant::where('exam_id', $exam->id)->pluck('code')
            ->merge($exam->sessions()->get()->map(fn ($s) => $s->test_info['code'] ?? ''))
            ->map(fn ($c) => preg_match('/^'.$prefix.'(\d+)$/', $c, $m) ? (int) $m[1] : 0)
            ->max() ?? 0;

        return sprintf('%s%02d', $prefix, $last + 1);
    }
}
