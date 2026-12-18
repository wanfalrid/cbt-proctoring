<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function index(): View
    {
        $courses = Auth::user()->enrolledCourses()
            ->with('lecturer')
            ->withCount(['materials', 'exams', 'students'])
            ->orderBy('code')
            ->get();

        return view('student.courses.index', compact('courses'));
    }

    public function show(Course $course): View
    {
        $user = Auth::user();
        abort_unless($course->hasStudent($user), 403, 'Anda tidak terdaftar pada mata kuliah ini.');

        $course->load(['lecturer', 'materials'])->loadCount('students');
        $exams = $course->exams()->where('is_active', true)->withCount('questions')->orderBy('available_from')->get();
        $sessions = $user->examSessions()->whereIn('exam_id', $exams->pluck('id'))->get()->keyBy('exam_id');

        return view('student.courses.show', compact('course', 'exams', 'sessions'));
    }
}
