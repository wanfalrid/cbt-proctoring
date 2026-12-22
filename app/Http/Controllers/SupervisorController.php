<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\ExamSession;
use App\Models\ProctoringEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Controller for supervisor dashboard and monitoring.
 * Provides real-time monitoring of active exam sessions and detailed logs.
 */
class SupervisorController extends Controller
{
    /**
     * Display supervisor dashboard.
     */
    public function dashboard(): View|RedirectResponse
    {
        $user = Auth::user();

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        // Get supervisor's exams with stats
        $exams = $user->createdExams()
            ->with('course')
            ->withCount([
                'questions',
                'sessions',
                'sessions as active_sessions_count' => function ($query) {
                    $query->where('status', 'in_progress');
                },
                'sessions as flagged_sessions_count' => function ($query) {
                    $query->where('status', 'flagged');
                },
            ])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        // Get currently active sessions across all supervisor's exams
        $activeSessions = ExamSession::whereIn('exam_id', $user->createdExams()->pluck('id'))
            ->where('status', 'in_progress')
            ->with(['user', 'exam'])
            ->orderBy('proctoring_score', 'desc')
            ->get();

        // Stats
        $stats = [
            'total_exams' => $user->createdExams()->count(),
            'active_sessions' => $activeSessions->count(),
            'flagged_today' => ExamSession::whereIn('exam_id', $user->createdExams()->pluck('id'))
                ->where('status', 'flagged')
                ->whereDate('ended_at', today())
                ->count(),
        ];

        $stats['courses'] = $user->taughtCourses()->count();
        $stats['students'] = \App\Models\Course::where('lecturer_id', $user->id)
            ->withCount('students')->get()->sum('students_count');
        $courses = $user->taughtCourses()->withCount(['students', 'exams', 'materials'])->orderBy('code')->get();

        return view('supervisor.dashboard', compact('exams', 'activeSessions', 'stats', 'courses'));
    }

    /**
     * Monitor a specific exam.
     */
    public function monitorExam(Exam $exam): View
    {
        $this->authorizeExam($exam);

        $sessions = $exam->sessions()
            ->with('user')
            ->orderByRaw("CASE WHEN status = 'in_progress' THEN 0 ELSE 1 END")
            ->orderBy('proctoring_score', 'desc')
            ->paginate(20);

        return view('supervisor.monitor.exam', compact('exam', 'sessions'));
    }

    /**
     * Get live data for monitoring (AJAX/polling).
     */
    public function liveData(Exam $exam): JsonResponse
    {
        $this->authorizeExam($exam);

        // Get all sessions for this exam
        $sessions = $exam->sessions()
            ->with('user:id,name,student_id')
            ->get()
            ->map(function ($session) {
                // Get latest log
                $latestLog = $session->proctoringLogs()->latest()->first();

                return [
                    'id' => $session->id,
                    'user' => [
                        'name' => $session->user->name,
                        'student_id' => $session->user->student_id,
                    ],
                    'started_at' => $session->started_at->toIso8601String(),
                    'remaining_time' => $session->remaining_time,
                    'proctoring_score' => $session->proctoring_score,
                    'status' => $session->status,
                    'face_present' => $latestLog ? $latestLog->face_present : null,
                    'suspicious_events' => $session->suspicious_event_count,
                    'tab_switches' => $session->tab_switches,
                    'answered_count' => count($session->answers ?? []),
                    'total_questions' => $session->exam->question_count,
                ];
            });

        // Calculate stats
        $stats = [
            'total' => $sessions->count(),
            'active' => $sessions->where('status', 'in_progress')->count(),
            'completed' => $sessions->where('status', 'completed')->count(),
            'flagged' => $sessions->where('status', 'flagged')->count(),
        ];

        // Get recent violation events (last 5 minutes) with snapshots
        $recentEvents = ProctoringEvent::whereIn('exam_session_id', $exam->sessions()->pluck('id'))
            ->whereIn('event_type', ['face_missing', 'multi_face', 'look_away', 'look_down', 'tab_switch', 'window_blur'])
            ->where('created_at', '>=', now()->subMinutes(5))
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->with('examSession.user:id,name')
            ->get()
            ->map(function ($event) {
                return [
                    'id' => $event->id,
                    'event_type' => $event->event_type,
                    'severity' => $event->severity,
                    'metadata' => $event->metadata,
                    'snapshot' => $event->snapshot, // Include snapshot if available
                    'user_name' => $event->examSession->user->name ?? 'Tidak diketahui',
                    'created_at' => $event->created_at->toIso8601String(),
                ];
            });

        return response()->json([
            'sessions' => $sessions,
            'stats' => $stats,
            'recent_events' => $recentEvents,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * View detailed session logs.
     */
    public function sessionDetail(ExamSession $session): View
    {
        $exam = $session->exam;
        $this->authorizeExam($exam);

        $session->load(['user', 'exam.questions']);

        // Get proctoring logs with pagination
        $logs = $session->proctoringLogs()
            ->orderBy('created_at', 'desc')
            ->paginate(30);

        // Get all events
        $events = $session->proctoringEvents()
            ->orderBy('created_at', 'desc')
            ->get();

        // Calculate statistics
        $stats = $this->calculateSessionStats($session);

        // Deret waktu yaw/pitch untuk grafik (diringkas maks. 600 titik)
        $series = $session->proctoringLogs()
            ->orderBy('client_timestamp')
            ->get(['client_timestamp', 'yaw', 'pitch', 'face_present']);
        $step = max(1, (int) ceil($series->count() / 600));
        $series = $series->values()->filter(fn ($l, $i) => $i % $step === 0)->values();

        return view('supervisor.monitor.session', compact('session', 'logs', 'events', 'stats', 'series'));
    }

    /**
     * Get session logs as JSON (for live updates).
     */
    public function sessionLogs(ExamSession $session): JsonResponse
    {
        $exam = $session->exam;
        $this->authorizeExam($exam);

        $logs = $session->proctoringLogs()
            ->orderBy('created_at', 'desc')
            ->limit(60) // Last 60 seconds
            ->get();

        return response()->json([
            'logs' => $logs,
            'current_score' => $session->proctoring_score,
            'status' => $session->status,
        ]);
    }

    /**
     * Get session events as JSON.
     */
    public function sessionEvents(ExamSession $session): JsonResponse
    {
        $exam = $session->exam;
        $this->authorizeExam($exam);

        $events = $session->proctoringEvents()
            ->orderBy('created_at', 'desc')
            ->limit(100)
            ->get();

        return response()->json([
            'events' => $events,
        ]);
    }

    /**
     * Export session data as CSV.
     */
    public function exportSession(ExamSession $session)
    {
        $exam = $session->exam;
        $this->authorizeExam($exam);

        $logs = $session->proctoringLogs()->orderBy('created_at')->get();

        $filename = sprintf(
            'proctoring_logs_%s_%s_%s.csv',
            $session->user->student_id ?? $session->user_id,
            $exam->id,
            $session->started_at->format('Y-m-d_His')
        );

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function () use ($logs) {
            $file = fopen('php://output', 'w');

            // Header row
            fputcsv($file, [
                'timestamp',
                'yaw',
                'pitch',
                'roll',
                'face_present',
                'multi_face',
                'face_count',
                'status',
                'current_score',
            ]);

            foreach ($logs as $log) {
                fputcsv($file, [
                    $log->client_timestamp->toIso8601String(),
                    $log->yaw,
                    $log->pitch,
                    $log->roll,
                    $log->face_present ? 1 : 0,
                    $log->multi_face ? 1 : 0,
                    $log->face_count,
                    $log->status,
                    $log->current_score,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Calculate statistics for a session.
     */
    private function calculateSessionStats(ExamSession $session): array
    {
        $logs = $session->proctoringLogs;
        $events = $session->proctoringEvents;

        $totalLogs = $logs->count();

        return [
            'total_logs' => $totalLogs,
            'face_present_rate' => $totalLogs > 0
                ? round(($logs->where('face_present', true)->count() / $totalLogs) * 100, 1)
                : 0,
            'suspicious_logs' => $logs->where('status', '!=', 'normal')->count(),
            'total_events' => $events->count(),
            'violation_events' => $events->filter->isViolation()->count(),
            'events_by_type' => $events->groupBy('event_type')
                ->map->count()
                ->toArray(),
            'avg_yaw' => $logs->avg('yaw'),
            'avg_pitch' => $logs->avg('pitch'),
            'max_yaw' => $logs->max('yaw'),
            'min_yaw' => $logs->min('yaw'),
            'max_pitch' => $logs->max('pitch'),
            'min_pitch' => $logs->min('pitch'),
        ];
    }

    /**
     * Pemilik ujian atau admin.
     */
    private function authorizeExam(Exam $exam): void
    {
        if (! Auth::user()->canManageExam($exam)) {
            abort(403, 'Anda tidak memiliki akses ke ujian ini.');
        }
    }
}
