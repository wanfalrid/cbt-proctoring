<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $user = Auth::user();

        $courses = $user->enrolledCourses()
            ->with('lecturer')
            ->withCount(['materials', 'exams'])
            ->orderBy('code')
            ->get();

        $sessions = $user->gradedSessions()->pluck('status', 'exam_id');

        $upcomingExams = Exam::visibleTo($user)
            ->with('course')
            ->withCount('questions')
            ->where('is_active', true)
            ->where('available_until', '>=', now())
            ->orderBy('available_from')
            ->get()
            ->reject(fn ($exam) => in_array($sessions[$exam->id] ?? null, ['completed', 'flagged']))
            ->take(5);

        $recentResults = $user->gradedSessions()
            ->with('exam.course')
            ->whereIn('status', ['completed', 'flagged'])
            ->latest('ended_at')
            ->limit(5)
            ->get();

        $stats = [
            'courses' => $courses->count(),
            'open_exams' => $upcomingExams->filter(fn ($e) => $e->availability === 'open')->count(),
            'completed' => $user->gradedSessions()->whereIn('status', ['completed', 'flagged'])->count(),
            'average' => round((float) $user->gradedSessions()->whereIn('status', ['completed', 'flagged'])->get()->avg('percentage_score'), 1),
        ];

        return view('student.dashboard', compact('courses', 'upcomingExams', 'recentResults', 'stats', 'sessions'));
    }
}
