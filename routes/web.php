<?php

use App\Http\Controllers\ExamController;
use App\Http\Controllers\ExamSessionController;
use App\Http\Controllers\SupervisorController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Public landing page
Route::get('/', function () {
    return view('welcome');
});

// Dashboard redirect based on role
Route::get('/dashboard', function () {
    if (auth()->user()->isSupervisor()) {
        return redirect()->route('supervisor.dashboard');
    }
    return redirect()->route('student.exams.available');
})->middleware(['auth', 'verified'])->name('dashboard');

// Profile routes (from Breeze)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

/*
|--------------------------------------------------------------------------
| Supervisor Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'supervisor'])->prefix('supervisor')->name('supervisor.')->group(function () {
    // Dashboard
    Route::get('/dashboard', [SupervisorController::class, 'dashboard'])->name('dashboard');

    // Exam management
    Route::resource('exams', ExamController::class);
    
    // Question management
    Route::get('/exams/{exam}/questions', [ExamController::class, 'createQuestions'])
        ->name('exams.questions.create');
    Route::post('/exams/{exam}/questions', [ExamController::class, 'storeQuestion'])
        ->name('exams.questions.store');
    Route::delete('/exams/{exam}/questions/{question}', [ExamController::class, 'destroyQuestion'])
        ->name('exams.questions.destroy');

    // Monitoring
    Route::get('/monitor/exam/{exam}', [SupervisorController::class, 'monitorExam'])
        ->name('monitor.exam');
    Route::get('/monitor/exam/{exam}/live', [SupervisorController::class, 'liveData'])
        ->name('monitor.exam.live');
    Route::get('/monitor/session/{session}', [SupervisorController::class, 'sessionDetail'])
        ->name('monitor.session');
    Route::get('/monitor/session/{session}/logs', [SupervisorController::class, 'sessionLogs'])
        ->name('monitor.session.logs');
    Route::get('/monitor/session/{session}/events', [SupervisorController::class, 'sessionEvents'])
        ->name('monitor.session.events');
    Route::get('/monitor/session/{session}/export', [SupervisorController::class, 'exportSession'])
        ->name('monitor.session.export');
});

/*
|--------------------------------------------------------------------------
| Student Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'student'])->prefix('student')->name('student.')->group(function () {
    // Available exams
    Route::get('/exams', [ExamSessionController::class, 'availableExams'])
        ->name('exams.available');
    
    // Consent page
    Route::get('/exams/{exam}/consent', [ExamSessionController::class, 'showConsent'])
        ->name('exams.consent');
    
    // Start exam
    Route::post('/exams/{exam}/start', [ExamSessionController::class, 'start'])
        ->name('exams.start');
    
    // Take exam (main exam interface)
    Route::get('/session/{session}', [ExamSessionController::class, 'take'])
        ->name('exams.take');
    
    // Save answer (AJAX)
    Route::post('/session/{session}/answer', [ExamSessionController::class, 'saveAnswer'])
        ->name('exams.answer');
    
    // Submit exam
    Route::post('/session/{session}/submit', [ExamSessionController::class, 'submit'])
        ->name('exams.submit');
    
    // View result
    Route::get('/session/{session}/result', [ExamSessionController::class, 'result'])
        ->name('exams.result');
    
    // Track events (tab switch, etc.)
    Route::post('/session/{session}/track', [ExamSessionController::class, 'trackEvent'])
        ->name('exams.track');
    
    // Get session status
    Route::get('/session/{session}/status', [ExamSessionController::class, 'status'])
        ->name('exams.status');
});

require __DIR__.'/auth.php';
