<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Exam;
use App\Models\Question;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\View\View;

/**
 * Controller for exam management (supervisor functions).
 * Handles CRUD operations for exams and questions.
 */
class ExamController extends Controller
{
    private const ATTRIBUTES = [
        'course_id' => 'mata kuliah',
        'title' => 'judul ujian',
        'description' => 'deskripsi',
        'duration_minutes' => 'durasi',
        'passing_score' => 'nilai lulus',
        'available_from' => 'waktu mulai',
        'available_until' => 'waktu selesai',
        'max_proctoring_score' => 'batas skor pelanggaran',
    ];

    /**
     * Display list of exams for supervisor.
     */
    public function index(): View
    {
        $courseId = request()->integer('course') ?: null;

        $exams = Auth::user()->manageableExams()
            ->with('course', 'creator')
            ->withCount('questions', 'sessions')
            ->when($courseId, fn ($q) => $q->where('course_id', $courseId))
            ->orderBy('created_at', 'desc')
            ->paginate(10)
            ->withQueryString();

        $courses = Auth::user()->manageableCourses()->orderBy('code')->get();

        return view('supervisor.exams.index', compact('exams', 'courses', 'courseId'));
    }

    /**
     * Form buat ujian.
     */
    public function create(): View
    {
        $courses = Auth::user()->manageableCourses()->orderBy('code')->get();
        $selectedCourse = request()->integer('course') ?: null;

        return view('supervisor.exams.create', compact('courses', 'selectedCourse'));
    }

    /**
     * Store new exam.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'course_id' => ['nullable', $this->courseRule()],
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'duration_minutes' => 'required|integer|min:5|max:480',
            'passing_score' => 'required|integer|min:0|max:100',
            'available_from' => 'required|date|after_or_equal:now',
            'available_until' => 'required|date|after:available_from',
            'shuffle_questions' => 'boolean',
            'shuffle_options' => 'boolean',
            'max_proctoring_score' => 'required|integer|min:10|max:200',
        ], [], self::ATTRIBUTES);

        $validated['created_by'] = $this->ownerFor($validated['course_id'] ?? null);
        $validated['shuffle_questions'] = $request->boolean('shuffle_questions');
        $validated['shuffle_options'] = $request->boolean('shuffle_options');

        $exam = Exam::create($validated);

        return redirect()
            ->route('supervisor.exams.questions.create', $exam)
            ->with('success', 'Ujian dibuat. Sekarang tambahkan soalnya.');
    }

    /**
     * Show exam details.
     */
    public function show(Exam $exam): View
    {
        $this->authorizeExam($exam);

        $exam->load('questions');

        return view('supervisor.exams.show', compact('exam'));
    }

    /**
     * Show form to edit exam.
     */
    public function edit(Exam $exam): View
    {
        $this->authorizeExam($exam);
        $courses = Auth::user()->manageableCourses()->orderBy('code')->get();

        return view('supervisor.exams.edit', compact('exam', 'courses'));
    }

    /**
     * Update exam.
     */
    public function update(Request $request, Exam $exam): RedirectResponse
    {
        $this->authorizeExam($exam);

        $validated = $request->validate([
            'course_id' => ['nullable', $this->courseRule()],
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'duration_minutes' => 'required|integer|min:5|max:480',
            'passing_score' => 'required|integer|min:0|max:100',
            'available_from' => 'required|date',
            'available_until' => 'required|date|after:available_from',
            'is_active' => 'boolean',
            'shuffle_questions' => 'boolean',
            'shuffle_options' => 'boolean',
            'max_proctoring_score' => 'required|integer|min:10|max:200',
        ], [], self::ATTRIBUTES);

        $validated['is_active'] = $request->boolean('is_active');
        $validated['shuffle_questions'] = $request->boolean('shuffle_questions');
        $validated['shuffle_options'] = $request->boolean('shuffle_options');

        $exam->update($validated);

        return redirect()
            ->route('supervisor.exams.show', $exam)
            ->with('success', 'Ujian berhasil diperbarui.');
    }

    /**
     * Delete exam.
     */
    public function destroy(Exam $exam): RedirectResponse
    {
        $this->authorizeExam($exam);

        $exam->delete();

        return redirect()
            ->route('supervisor.exams.index')
            ->with('success', 'Ujian dihapus.');
    }

    /**
     * Show form to add questions.
     */
    public function createQuestions(Exam $exam): View
    {
        $this->authorizeExam($exam);

        $exam->load('questions');

        return view('supervisor.exams.questions', compact('exam'));
    }

    /**
     * Store a new question.
     */
    public function storeQuestion(Request $request, Exam $exam): RedirectResponse
    {
        $this->authorizeExam($exam);

        $validated = $request->validate([
            'question_text' => 'required|string',
            'options' => 'required|array|min:2|max:6',
            'options.*' => 'required|string|max:500',
            'correct_option' => 'required|integer|min:0',
            'points' => 'required|integer|min:1|max:100',
        ], [], [
            'question_text' => 'teks soal',
            'options' => 'pilihan jawaban',
            'options.*' => 'pilihan jawaban',
            'correct_option' => 'kunci jawaban',
            'points' => 'poin',
        ]);

        // Validate correct_option is within options range
        if ($validated['correct_option'] >= count($validated['options'])) {
            return back()->withErrors(['correct_option' => 'Kunci jawaban tidak valid.']);
        }

        $validated['exam_id'] = $exam->id;
        $validated['order'] = $exam->questions()->count();

        Question::create($validated);

        return redirect()
            ->route('supervisor.exams.questions.create', $exam)
            ->with('success', 'Soal berhasil ditambahkan.');
    }

    /**
     * Delete a question.
     */
    public function destroyQuestion(Exam $exam, Question $question): RedirectResponse
    {
        $this->authorizeExam($exam);

        if ($question->exam_id !== $exam->id) {
            abort(403);
        }

        $question->delete();

        return redirect()
            ->route('supervisor.exams.questions.create', $exam)
            ->with('success', 'Soal dihapus.');
    }

    /**
     * Dosen hanya boleh memilih mata kuliah yang diampu; admin boleh semua.
     */
    private function courseRule(): Exists
    {
        $rule = Rule::exists('kelas', 'id');

        return Auth::user()->isAdmin() ? $rule : $rule->where('lecturer_id', Auth::id());
    }

    /**
     * Ujian yang dibuat admin untuk suatu mata kuliah menjadi milik dosen
     * pengampunya, agar dosen tetap dapat mengelola dan meninjaunya.
     */
    private function ownerFor(int|string|null $courseId): int
    {
        if ($courseId && Auth::user()->isAdmin()) {
            return Course::find($courseId)->lecturer_id ?? Auth::id();
        }

        return Auth::id();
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
