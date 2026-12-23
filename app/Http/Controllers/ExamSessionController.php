<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\ExamSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Controller for exam sessions (student taking exams).
 * Handles the complete exam-taking flow including start, answer submission, and finish.
 */
class ExamSessionController extends Controller
{
    /**
     * Display available exams for students.
     */
    public function availableExams(): View
    {
        $now = now();

        $exams = Exam::visibleTo(Auth::user())
            ->with('course')
            ->where('is_active', true)
            ->where('available_until', '>=', $now->copy()->subDays(14))
            ->withCount('questions')
            ->orderBy('available_from')
            ->get();

        // Get user's existing sessions
        $userSessions = Auth::user()->gradedSessions()
            ->pluck('status', 'exam_id')
            ->toArray();

        return view('student.exams.available', compact('exams', 'userSessions'));
    }

    /**
     * Show consent page before starting exam.
     */
    public function showConsent(Exam $exam): View|RedirectResponse
    {
        if (! $this->canSee($exam)) {
            abort(403, 'Ujian ini bukan untuk kelas yang Anda ikuti.');
        }
        if (! $exam->isAvailable()) {
            return redirect()
                ->route('student.exams.available')
                ->with('error', 'Ujian ini sedang tidak tersedia.');
        }

        if ($exam->is_guided_test) {
            $running = Auth::user()->examSessions()->where('exam_id', $exam->id)->where('status', 'in_progress')->latest('id')->first();

            return view('student.exams.consent', ['exam' => $exam, 'running' => $running]);
        }

        // Check if user already has a completed session
        $existingSession = Auth::user()->examSessions()
            ->where('exam_id', $exam->id)
            ->whereIn('status', ['completed', 'flagged'])
            ->first();

        if ($existingSession) {
            return redirect()
                ->route('student.exams.available')
                ->with('error', 'Anda sudah menyelesaikan ujian ini.');
        }

        return view('student.exams.consent', compact('exam'));
    }

    /**
     * Start an exam session after consent.
     */
    public function start(Request $request, Exam $exam): RedirectResponse
    {
        if (! $this->canSee($exam)) {
            abort(403, 'Ujian ini bukan untuk kelas yang Anda ikuti.');
        }
        if (! $exam->isAvailable()) {
            return redirect()
                ->route('student.exams.available')
                ->with('error', 'Ujian ini sedang tidak tersedia.');
        }

        if ($exam->is_guided_test && $request->has('code')) {
            return $this->startGuidedTest($request, $exam);
        }

        // Check for existing active session
        $existingSession = Auth::user()->examSessions()
            ->where('exam_id', $exam->id)
            ->where('status', 'in_progress')
            ->first();

        if ($existingSession) {
            return redirect()->route('student.exams.take', $existingSession);
        }

        // Check for completed session
        $completedSession = Auth::user()->examSessions()
            ->where('exam_id', $exam->id)
            ->whereIn('status', ['completed', 'flagged'])
            ->first();

        if ($completedSession) {
            return redirect()
                ->route('student.exams.available')
                ->with('error', 'Anda sudah menyelesaikan ujian ini.');
        }

        // Create new session
        $session = ExamSession::create([
            'exam_id' => $exam->id,
            'user_id' => Auth::id(),
            'started_at' => now(),
            'status' => 'in_progress',
            'consent_given' => true,
            'camera_granted' => $request->boolean('camera_granted'),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'answers' => [],
        ]);

        return redirect()->route('student.exams.take', $session);
    }

    /**
     * Uji terpandu: satu akun dipakai bergantian, tiap peserta memakai kode sendiri.
     */
    private function startGuidedTest(Request $request, Exam $exam): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9][A-Za-z0-9 _-]*$/'],
            'glasses' => 'required|boolean',
            'lighting' => 'required|in:terang,redup',
            'distance_cm' => 'required|integer|min:20|max:150',
        ], [], ['code' => 'kode peserta', 'glasses' => 'kacamata', 'lighting' => 'pencahayaan', 'distance_cm' => 'jarak duduk']);

        $code = strtoupper(trim($data['code']));
        $used = $exam->sessions()->whereIn('status', ['completed', 'flagged'])->get()
            ->contains(fn ($s) => ($s->test_info['code'] ?? null) === $code && empty($s->test_info['excluded']));
        if ($used) {
            return back()->withInput()->withErrors(['code' => "Kode $code sudah dipakai. Pakai kode lain, atau minta dosen mengecualikan sesi lamanya."]);
        }

        // Klik ganda atau kode yang sama: lanjutkan sesi yang sedang berjalan
        $running = Auth::user()->examSessions()->where('exam_id', $exam->id)->where('status', 'in_progress');
        $same = (clone $running)->get()->first(fn ($s) => ($s->test_info['code'] ?? null) === $code);
        if ($same) {
            return redirect()->route('student.exams.take', $same);
        }

        // Sesi peserta sebelumnya yang tidak selesai ditutup agar tidak tercampur
        $running->update(['status' => 'abandoned', 'ended_at' => now()]);

        $session = ExamSession::create([
            'exam_id' => $exam->id,
            'user_id' => Auth::id(),
            'started_at' => now(),
            'status' => 'in_progress',
            'consent_given' => true,
            'camera_granted' => $request->boolean('camera_granted'),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'answers' => [],
            'test_info' => [
                'code' => $code,
                'glasses' => (bool) $data['glasses'],
                'lighting' => $data['lighting'],
                'distance_cm' => (int) $data['distance_cm'],
            ],
        ]);

        return redirect()->route('student.exams.take', $session);
    }

    /**
     * Display the exam-taking interface.
     */
    public function take(ExamSession $session): View|RedirectResponse
    {
        // Authorize access
        if ($session->user_id !== Auth::id()) {
            abort(403);
        }

        // Check if session is still valid
        if ($session->status !== 'in_progress') {
            return redirect()
                ->route('student.exams.result', $session)
                ->with('info', 'Sesi ujian ini sudah berakhir.');
        }

        // Check if time has expired
        if ($session->hasExpired()) {
            $this->finishSession($session);

            return redirect()
                ->route('student.exams.result', $session)
                ->with('info', 'Waktu habis. Jawaban Anda sudah dikirim otomatis.');
        }

        $exam = $session->exam;
        $questions = $exam->questions;

        // Shuffle if enabled
        if ($exam->shuffle_questions) {
            $questions = $questions->shuffle();
        }

        return view('student.exams.take', compact('session', 'exam', 'questions'));
    }

    /**
     * Save answer for a question (AJAX).
     */
    public function saveAnswer(Request $request, ExamSession $session): JsonResponse
    {
        if ($session->user_id !== Auth::id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        if ($session->status !== 'in_progress') {
            return response()->json(['error' => 'Session ended'], 400);
        }

        if ($session->hasExpired()) {
            $this->finishSession($session);

            return response()->json(['error' => 'Time expired', 'redirect' => route('student.exams.result', $session)], 400);
        }

        $validated = $request->validate([
            'question_id' => 'required|integer|exists:soal,id',
            'answer' => 'nullable|integer|min:0',
        ]);

        // Verify question belongs to this exam
        $question = $session->exam->questions()->find($validated['question_id']);
        if (! $question) {
            return response()->json(['error' => 'Invalid question'], 400);
        }

        // Update answers
        $answers = $session->answers ?? [];
        if ($validated['answer'] !== null) {
            $answers[$validated['question_id']] = $validated['answer'];
        } else {
            unset($answers[$validated['question_id']]);
        }

        $session->update(['answers' => $answers]);

        return response()->json([
            'success' => true,
            'answered_count' => count($answers),
            'remaining_time' => $session->remaining_time,
        ]);
    }

    /**
     * Submit exam (finish session).
     */
    public function submit(Request $request, ExamSession $session): RedirectResponse|JsonResponse
    {
        if ($session->user_id !== Auth::id()) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
            abort(403);
        }

        if ($session->status !== 'in_progress') {
            if ($request->expectsJson()) {
                return response()->json(['redirect' => route('student.exams.result', $session)]);
            }

            return redirect()->route('student.exams.result', $session);
        }

        $this->finishSession($session);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'redirect' => route('student.exams.result', $session),
            ]);
        }

        return redirect()
            ->route('student.exams.result', $session)
            ->with('success', 'Ujian berhasil dikirim.');
    }

    /**
     * Display exam result.
     */
    public function result(ExamSession $session): View
    {
        if ($session->user_id !== Auth::id()) {
            abort(403);
        }

        $session->load(['exam.questions', 'proctoringEvents' => function ($query) {
            $query->orderBy('created_at', 'desc')->limit(20);
        }]);

        return view('student.exams.result', compact('session'));
    }

    /**
     * Track tab switch or reload (AJAX).
     */
    public function trackEvent(Request $request, ExamSession $session): JsonResponse
    {
        if ($session->user_id !== Auth::id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'event_type' => 'required|in:tab_switch,reload',
        ]);

        if ($validated['event_type'] === 'tab_switch') {
            $session->increment('tab_switches');
        } else {
            $session->increment('reload_attempts');
        }

        return response()->json(['success' => true]);
    }

    /**
     * Get session status (for polling).
     */
    public function status(ExamSession $session): JsonResponse
    {
        if ($session->user_id !== Auth::id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return response()->json([
            'status' => $session->status,
            'remaining_time' => $session->remaining_time,
            'proctoring_score' => $session->proctoring_score,
            'answered_count' => count($session->answers ?? []),
        ]);
    }

    /**
     * Finish the exam session and calculate score.
     */
    private function canSee(Exam $exam): bool
    {
        return $exam->course_id === null
            || Auth::user()->enrolledCourses()->whereKey($exam->course_id)->exists();
    }

    private function finishSession(ExamSession $session): void
    {
        $session->calculateScore();

        // Determine final status based on proctoring score
        $status = $session->isHighRisk() ? 'flagged' : 'completed';

        $session->update([
            'ended_at' => now(),
            'status' => $status,
            'score' => $session->score,
            'total_points' => $session->total_points,
        ]);
    }
}
