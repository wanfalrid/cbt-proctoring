<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\ExamSession;
use App\Models\GuidedStep;
use App\Models\Question;
use App\Models\TestParticipant;
use App\Support\GuidedTest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Uji terpandu: pembuatan, pencatatan langkah, dan hasil otomatis.
 */
class GuidedTestController extends Controller
{
    private const QUESTIONS = [
        ['Perangkat yang menjalankan instruksi program pada komputer adalah...', ['CPU', 'Monitor', 'Keyboard', 'Printer'], 0],
        ['Hasil dari 12 + 8 × 2 adalah...', ['40', '28', '32', '20'], 1],
        ['Bahasa yang dipakai untuk mengatur tampilan halaman web adalah...', ['SQL', 'CSS', 'C', 'PHP'], 1],
        ['Satuan terkecil data pada komputer adalah...', ['Byte', 'Bit', 'Kilobyte', 'Megabyte'], 1],
        ['Struktur data dengan prinsip masuk terakhir keluar pertama disebut...', ['Queue', 'Array', 'Stack', 'Tree'], 2],
        ['Perintah SQL untuk mengambil data adalah...', ['SELECT', 'INSERT', 'UPDATE', 'DELETE'], 0],
        ['Protokol yang mengamankan komunikasi halaman web adalah...', ['FTP', 'HTTP', 'HTTPS', 'SMTP'], 2],
        ['Bilangan biner 1010 sama dengan bilangan desimal...', ['8', '10', '12', '14'], 1],
    ];

    /**
     * Buat ujian uji terpandu yang langsung siap dipakai.
     */
    public function store(): RedirectResponse
    {
        $exam = DB::transaction(function () {
            $exam = Exam::create([
                'created_by' => Auth::id(),
                'title' => 'Uji Terpandu '.now()->translatedFormat('d M Y, H:i'),
                'description' => 'Penelitian tugas akhir Muhammad Najwan Naufal Alfarid, Politeknik Enjinering Indorama, untuk mengukur ketepatan aplikasi pengawas ujian. Yang dinilai adalah aplikasinya, bukan Anda.',
                'duration_minutes' => 20,
                'passing_score' => 0,
                'available_from' => now(),
                'available_until' => now()->addDays(90),
                'max_proctoring_score' => 50,
                'is_active' => true,
            ]);
            $exam->forceFill(['is_guided_test' => true, 'guided_token' => Str::lower(Str::random(12))])->save();
            foreach (self::QUESTIONS as $i => [$text, $options, $correct]) {
                Question::create(['exam_id' => $exam->id, 'question_text' => $text, 'options' => $options, 'correct_option' => $correct, 'points' => 1, 'order' => $i]);
            }

            return $exam;
        });

        return redirect()->route('supervisor.guided.results', $exam)
            ->with('success', 'Uji terpandu siap. Bagikan link peserta di bawah.');
    }

    /**
     * Catat satu langkah yang sudah dijalankan (AJAX dari halaman ujian).
     */
    public function storeStep(Request $request, ExamSession $session): JsonResponse
    {
        abort_unless($session->user_id === Auth::id(), 403);
        abort_unless($session->exam->is_guided_test && $session->isInProgress(), 400);

        $data = $request->validate([
            'step_key' => ['required', Rule::in(array_keys(GuidedTest::STEPS))],
            'started_ms' => 'required|integer|min:1',
            'ended_ms' => 'required|integer|gt:started_ms',
        ]);

        // Kiriman ulang karena koneksi buruk tidak menimpa catatan pertama
        GuidedStep::firstOrCreate(
            ['exam_session_id' => $session->id, 'step_key' => $data['step_key']],
            $data
        );

        return response()->json(['success' => true]);
    }

    public function results(Exam $exam): View
    {
        $sessions = $this->sessions($exam);
        $counted = $sessions->filter(fn ($s) => GuidedTest::isCounted($s));

        return view('supervisor.guided.results', [
            'exam' => $exam,
            'sessions' => $sessions,
            'counted' => $counted,
            'summary' => GuidedTest::summarize($counted),
            'evaluations' => $sessions->mapWithKeys(fn ($s) => [$s->id => GuidedTest::evaluate($s)]),
        ]);
    }

    public function session(ExamSession $session): View
    {
        $this->authorizeExam($session->exam);
        $session->load(['guidedSteps', 'proctoringEvents', 'exam', 'participant']);

        return view('supervisor.guided.session', ['session' => $session, 'evaluation' => GuidedTest::evaluate($session)]);
    }

    /**
     * Buka atau tutup link peserta.
     */
    public function toggleLink(Exam $exam): RedirectResponse
    {
        $this->authorizeExam($exam);
        abort_unless($exam->is_guided_test, 404);
        $exam->update(['is_active' => ! $exam->is_active]);

        return back()->with('success', $exam->is_active ? 'Link peserta dibuka.' : 'Link peserta ditutup.');
    }

    /**
     * Hapus nama dan email semua peserta. Hasil uji tetap ada karena hanya memakai kode.
     */
    public function forgetIdentities(Exam $exam): RedirectResponse
    {
        $this->authorizeExam($exam);
        TestParticipant::where('exam_id', $exam->id)->update(['name' => null, 'email' => null]);

        return back()->with('success', 'Nama dan email semua peserta sudah dihapus.');
    }

    /**
     * Tandai langkah sah atau tidak sah. Alasan wajib agar pengecualian dapat ditelusuri.
     */
    public function updateStep(Request $request, GuidedStep $step): RedirectResponse
    {
        $this->authorizeExam($step->examSession->exam);
        $valid = $request->boolean('is_valid');
        $data = $request->validate(['reason' => [$valid ? 'nullable' : 'required', 'string', 'max:200']], [], ['reason' => 'alasan']);
        $step->update(['is_valid' => $valid, 'invalid_reason' => $valid ? null : $data['reason']]);

        return back()->with('success', $valid ? 'Langkah dihitung kembali.' : 'Langkah tidak dihitung.');
    }

    public function updateSession(Request $request, ExamSession $session): RedirectResponse
    {
        $this->authorizeExam($session->exam);
        $include = $request->boolean('include');
        $data = $request->validate(['reason' => [$include ? 'nullable' : 'required', 'string', 'max:200']], [], ['reason' => 'alasan']);
        $info = $session->test_info ?? [];
        unset($info['excluded']);
        if (! $include) {
            $info['excluded'] = $data['reason'];
        }
        $session->update(['test_info' => $info]);

        return back()->with('success', $include ? 'Peserta dihitung kembali.' : 'Peserta tidak dihitung.');
    }

    /**
     * Hapus seluruh data satu peserta atas permintaannya: akun sementara beserta sesi,
     * log, kejadian, langkah, dan identitasnya (terhapus berantai).
     */
    public function destroySession(ExamSession $session): RedirectResponse
    {
        $exam = $session->exam;
        $this->authorizeExam($exam);
        abort_unless($exam->is_guided_test && $session->user->isParticipant(), 404);
        $session->user->delete();

        return redirect()->route('supervisor.guided.results', $exam)->with('success', 'Semua data peserta itu sudah dihapus.');
    }

    /**
     * Satu baris per langkah, untuk lampiran dan pemeriksaan ulang.
     */
    public function export(Exam $exam): StreamedResponse
    {
        $sessions = $this->sessions($exam);
        $time = fn (int $ms) => now()->setTimestamp(intdiv($ms, 1000))->format('H:i:s').sprintf('.%03d', $ms % 1000);
        $safe = fn (?string $v) => $v !== null && preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v;

        return response()->streamDownload(function () use ($sessions, $time, $safe) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Peserta', 'Tanggal', 'Kacamata', 'Cahaya', 'Jarak', 'Laptop', 'Wajah kedua', 'Dihitung', 'Alasan peserta tidak dihitung', 'Langkah', 'Kejadian seharusnya', 'Mulai', 'Selesai', 'Kejadian tercatat', 'Hasil', 'Kata peserta', 'Langkah sah', 'Alasan langkah tidak sah']);
            foreach ($sessions as $s) {
                $i = $s->test_info ?? [];
                $base = [$i['code'] ?? '-', $s->started_at->format('Y-m-d'), ! empty($i['glasses']) ? 'Ya' : 'Tidak', $i['lighting'] ?? '-', GuidedTest::distance($i), $safe($i['laptop'] ?? '-'), GuidedTest::HELPERS[$i['helper'] ?? ''] ?? '-',
                    GuidedTest::isCounted($s) ? 'Ya' : 'Tidak', $safe($i['excluded'] ?? (GuidedTest::isComplete($s) ? '' : 'Sesi belum selesai'))];
                $list = fn ($events) => $events->map(fn ($e) => GuidedTest::TYPES[$e->event_type].' '.$e->client_timestamp->format('H:i:s'))->implode('; ');
                $eval = GuidedTest::evaluate($s);
                foreach ($eval['steps'] as $row) {
                    fputcsv($out, [...$base, $row['def']['label'], GuidedTest::TYPES[$row['def']['expected']] ?? 'Tidak ada',
                        $time($row['step']->started_ms), $time($row['step']->ended_ms), $list($row['events']), $row['outcome'],
                        ['Tidak ditanya', 'Tidak dilakukan', 'Dilakukan'][$row['step']->self_report === null ? 0 : 1 + (int) $row['step']->self_report],
                        $row['step']->is_valid ? 'Ya' : 'Tidak', $safe($row['step']->invalid_reason)]);
                }
                if ($eval['outside']->isNotEmpty()) {
                    fputcsv($out, [...$base, 'Di sela langkah', 'Tidak ada', '', '', $list($eval['outside']), 'FP', '', 'Ya', '']);
                }
            }
            fclose($out);
        }, 'hasil-uji-terpandu-'.$exam->id.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function sessions(Exam $exam)
    {
        $this->authorizeExam($exam);
        abort_unless($exam->is_guided_test, 404);

        return $exam->sessions()->with(['guidedSteps', 'proctoringEvents', 'participant'])->orderBy('started_at')->get();
    }

    private function authorizeExam(Exam $exam): void
    {
        abort_unless(Auth::user()->canManageExam($exam), 403, 'Anda tidak memiliki akses ke ujian ini.');
    }
}
