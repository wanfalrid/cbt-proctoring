<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\ExamSessionController;
use App\Http\Controllers\GuidedEntryController;
use App\Http\Controllers\GuidedTestController;
use App\Http\Controllers\Lecturer;
use App\Http\Controllers\MaterialDownloadController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Student;
use App\Http\Controllers\SupervisorController;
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

// Uji terpandu: dibuka peserta lewat link, tanpa login
Route::prefix('uji/{token}')->name('guided.')->group(function () {
    Route::get('/', [GuidedEntryController::class, 'show'])->name('show');
    Route::post('/', [GuidedEntryController::class, 'start'])->middleware('throttle:30,1')->name('start');
    Route::get('/selesai', [GuidedEntryController::class, 'done'])->name('done');
    Route::post('/selesai', [GuidedEntryController::class, 'report'])->name('report');
});

// Dashboard redirect based on role
Route::get('/dashboard', function () {
    $user = auth()->user();
    if ($user->isAdmin()) {
        return redirect()->route('admin.dashboard');
    }
    if ($user->isSupervisor()) {
        return redirect()->route('supervisor.dashboard');
    }

    return redirect()->route('student.dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Profile routes (from Breeze)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/materials/{material}/download', MaterialDownloadController::class)->name('materials.download');
});

/*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', Admin\DashboardController::class)->name('dashboard');
    Route::resource('users', Admin\UserController::class)->except('show');
    Route::resource('courses', Admin\CourseController::class);
    Route::post('/courses/{course}/students', [Admin\CourseController::class, 'enroll'])->name('courses.enroll');
    Route::delete('/courses/{course}/students/{user}', [Admin\CourseController::class, 'unenroll'])->name('courses.unenroll');
});

/*
|--------------------------------------------------------------------------
| Dosen (Lecturer) LMS Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'supervisor'])->prefix('dosen')->name('lecturer.')->group(function () {
    Route::get('/courses', [Lecturer\CourseController::class, 'index'])->name('courses.index');
    Route::get('/courses/{course}', [Lecturer\CourseController::class, 'show'])->name('courses.show');
    Route::get('/courses/{course}/grades/export', [Lecturer\CourseController::class, 'exportGrades'])->name('courses.grades.export');
    Route::post('/courses/{course}/materials', [Lecturer\MaterialController::class, 'store'])->name('materials.store');
    Route::delete('/courses/{course}/materials/{material}', [Lecturer\MaterialController::class, 'destroy'])->name('materials.destroy');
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

    // Uji terpandu
    Route::post('/uji-terpandu', [GuidedTestController::class, 'store'])->name('guided.store');
    Route::get('/uji-terpandu/{exam}', [GuidedTestController::class, 'results'])->name('guided.results');
    Route::get('/uji-terpandu/{exam}/export', [GuidedTestController::class, 'export'])->name('guided.export');
    Route::get('/uji-terpandu/sesi/{session}', [GuidedTestController::class, 'session'])->name('guided.session');
    Route::patch('/uji-terpandu/{exam}/link', [GuidedTestController::class, 'toggleLink'])->name('guided.link');
    Route::delete('/uji-terpandu/{exam}/identitas', [GuidedTestController::class, 'forgetIdentities'])->name('guided.identities.destroy');
    Route::patch('/uji-terpandu/sesi/{session}', [GuidedTestController::class, 'updateSession'])->name('guided.session.update');
    Route::delete('/uji-terpandu/sesi/{session}', [GuidedTestController::class, 'destroySession'])->name('guided.session.destroy');
    Route::patch('/uji-terpandu/langkah/{step}', [GuidedTestController::class, 'updateStep'])->name('guided.step.update');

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
    Route::get('/dashboard', Student\DashboardController::class)->name('dashboard');
    Route::get('/courses', [Student\CourseController::class, 'index'])->name('courses.index');
    Route::get('/courses/{course}', [Student\CourseController::class, 'show'])->name('courses.show');
    Route::get('/grades', Student\GradeController::class)->name('grades');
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

    // Uji terpandu: catat langkah yang sudah dijalankan
    Route::post('/session/{session}/langkah', [GuidedTestController::class, 'storeStep'])
        ->name('exams.step');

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
