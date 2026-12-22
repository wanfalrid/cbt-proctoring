<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\ExamSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CourseController extends Controller
{
    public function index(): View|RedirectResponse
    {
        if (Auth::user()->isAdmin()) {
            return redirect()->route('admin.courses.index');
        }

        $courses = Auth::user()->taughtCourses()
            ->withCount(['students', 'exams', 'materials'])
            ->orderBy('code')
            ->get();

        return view('lecturer.courses.index', compact('courses'));
    }

    public function show(Request $request, Course $course): View
    {
        $this->authorizeCourse($course);

        $tab = in_array($request->query('tab'), ['materi', 'ujian', 'mahasiswa', 'nilai']) ? $request->query('tab') : 'materi';

        $course->load(['materials', 'students'])->loadCount(['students', 'exams', 'materials']);
        $exams = $course->exams()->withCount(['questions', 'sessions'])->orderBy('available_from')->get();

        $grades = $this->gradeMatrix($course, $exams);

        return view('lecturer.courses.show', compact('course', 'exams', 'tab', 'grades'));
    }

    public function exportGrades(Course $course): StreamedResponse
    {
        $this->authorizeCourse($course);

        $course->load('students');
        $exams = $course->exams()->orderBy('available_from')->get();
        $grades = $this->gradeMatrix($course, $exams);

        $filename = 'rekap_nilai_'.str($course->code)->slug('_').'_'.now()->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($course, $exams, $grades) {
            $out = fopen('php://output', 'w');
            $header = ['NIM', 'Nama'];
            foreach ($exams as $exam) {
                $header[] = $exam->title.' (nilai)';
                $header[] = $exam->title.' (skor pelanggaran)';
                $header[] = $exam->title.' (status)';
            }
            fputcsv($out, $header);

            foreach ($course->students as $student) {
                $row = [$student->student_id, $student->name];
                foreach ($exams as $exam) {
                    $s = $grades[$student->id][$exam->id] ?? null;
                    $row[] = $s ? $s->percentage_score : '';
                    $row[] = $s ? $s->proctoring_score : '';
                    $row[] = $s ? $s->status_label : 'Belum mengerjakan';
                }
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /**
     * Matriks [user_id][exam_id] => ExamSession.
     */
    private function gradeMatrix(Course $course, $exams): array
    {
        $sessions = ExamSession::with('exam')
            ->whereIn('exam_id', $exams->pluck('id'))
            ->whereIn('user_id', $course->students->pluck('id'))
            ->get();

        $matrix = [];
        foreach ($sessions as $session) {
            $matrix[$session->user_id][$session->exam_id] = $session;
        }

        return $matrix;
    }

    private function authorizeCourse(Course $course): void
    {
        abort_unless(Auth::user()->canManageCourse($course), 403, 'Anda bukan dosen pengampu mata kuliah ini.');
    }
}
