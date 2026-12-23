<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Exam;
use App\Models\ExamSession;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $stats = [
            'students' => User::where('role', 'student')->count(),
            'lecturers' => User::where('role', 'supervisor')->count(),
            'courses' => Course::count(),
            'exams' => Exam::count(),
            'active_sessions' => ExamSession::where('status', 'in_progress')->count(),
            'flagged_sessions' => ExamSession::where('status', 'flagged')->count(),
        ];

        $courses = Course::with('lecturer')
            ->withCount(['students', 'exams', 'materials'])
            ->latest()
            ->limit(6)
            ->get();

        $recentUsers = User::where('role', '!=', 'participant')->latest()->limit(6)->get();

        return view('admin.dashboard', compact('stats', 'courses', 'recentUsers'));
    }
}
