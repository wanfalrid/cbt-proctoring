<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class GradeController extends Controller
{
    public function __invoke(): View
    {
        $sessions = Auth::user()->gradedSessions()
            ->with('exam.course')
            ->whereIn('status', ['completed', 'flagged'])
            ->latest('ended_at')
            ->get();

        $byCourse = $sessions->groupBy(fn ($s) => $s->exam->course?->name ?? 'Ujian Umum');

        $summary = [
            'count' => $sessions->count(),
            'average' => round((float) $sessions->avg('percentage_score'), 1),
            'passed' => $sessions->filter->isPassed()->count(),
            'flagged' => $sessions->where('status', 'flagged')->count(),
        ];

        return view('student.grades', compact('sessions', 'byCourse', 'summary'));
    }
}
