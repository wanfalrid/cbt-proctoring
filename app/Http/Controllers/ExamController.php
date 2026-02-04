<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Controller for exam management (supervisor functions).
 * Handles CRUD operations for exams and questions.
 */
class ExamController extends Controller
{
    /**
     * Display list of exams for supervisor.
     */
    public function index(): View
    {
        $exams = Auth::user()->createdExams()
            ->withCount('questions', 'sessions')
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('supervisor.exams.index', compact('exams'));
    }

    /**
     * Show form to create new exam.
     */
    public function create(): View
    {
        return view('supervisor.exams.create');
    }

    /**
     * Store new exam.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'duration_minutes' => 'required|integer|min:5|max:480',
            'passing_score' => 'required|integer|min:0|max:100',
            'available_from' => 'required|date|after_or_equal:now',
            'available_until' => 'required|date|after:available_from',
            'shuffle_questions' => 'boolean',
            'shuffle_options' => 'boolean',
            'max_proctoring_score' => 'required|integer|min:10|max:200',
        ]);

        $validated['created_by'] = Auth::id();
        $validated['shuffle_questions'] = $request->boolean('shuffle_questions');
        $validated['shuffle_options'] = $request->boolean('shuffle_options');

        $exam = Exam::create($validated);

        return redirect()
            ->route('supervisor.exams.questions.create', $exam)
            ->with('success', 'Exam created! Now add questions.');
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
        
        return view('supervisor.exams.edit', compact('exam'));
    }

    /**
     * Update exam.
     */
    public function update(Request $request, Exam $exam): RedirectResponse
    {
        $this->authorizeExam($exam);

        $validated = $request->validate([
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
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $validated['shuffle_questions'] = $request->boolean('shuffle_questions');
        $validated['shuffle_options'] = $request->boolean('shuffle_options');

        $exam->update($validated);

        return redirect()
            ->route('supervisor.exams.show', $exam)
            ->with('success', 'Exam updated successfully.');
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
            ->with('success', 'Exam deleted successfully.');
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
        ]);

        // Validate correct_option is within options range
        if ($validated['correct_option'] >= count($validated['options'])) {
            return back()->withErrors(['correct_option' => 'Invalid correct option selected.']);
        }

        $validated['exam_id'] = $exam->id;
        $validated['order'] = $exam->questions()->count();

        Question::create($validated);

        return redirect()
            ->route('supervisor.exams.questions.create', $exam)
            ->with('success', 'Question added successfully.');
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
            ->with('success', 'Question deleted successfully.');
    }

    /**
     * Authorize that the current user owns this exam.
     */
    private function authorizeExam(Exam $exam): void
    {
        if ($exam->created_by !== Auth::id()) {
            abort(403, 'Unauthorized access to this exam.');
        }
    }
}
