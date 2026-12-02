<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Student\StudentExamController;
use App\Http\Controllers\Teacher\TeacherDashboardController;
use App\Http\Controllers\Teacher\TeacherExamController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthenticatedSessionController::class, 'create'])->name('home');
Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');

Route::middleware('guest')->group(function (): void {
    Route::post('/login/student', [AuthenticatedSessionController::class, 'storeStudent'])
        ->middleware('throttle:20,1')
        ->name('login.student');
    Route::post('/login/teacher', [AuthenticatedSessionController::class, 'storeTeacher'])
        ->middleware('throttle:20,1')
        ->name('login.teacher');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'role:student'])
    ->prefix('student')
    ->name('student.')
    ->group(function (): void {
        Route::get('/', fn () => redirect()->route('student.exams.index'))->name('index');
        Route::get('/exams', [StudentExamController::class, 'index'])->name('exams.index');
        Route::get('/exams/{exam}/lobby', [StudentExamController::class, 'lobby'])->name('exams.lobby');
        Route::post('/exams/{exam}/start', [StudentExamController::class, 'start'])->name('exams.start');

        Route::get('/attempts/{attempt}', [StudentExamController::class, 'showAttempt'])->name('attempts.show');
        Route::put('/attempts/{attempt}/answers/{question}', [StudentExamController::class, 'saveAnswer'])
            ->name('attempts.answers.save');
        Route::post('/attempts/{attempt}/heartbeat', [StudentExamController::class, 'heartbeat'])
            ->name('attempts.heartbeat');
        Route::post('/attempts/{attempt}/submit', [StudentExamController::class, 'submit'])
            ->name('attempts.submit');
    });

Route::middleware(['auth', 'role:teacher'])
    ->prefix('teacher')
    ->name('teacher.')
    ->group(function (): void {
        Route::get('/dashboard', [TeacherDashboardController::class, 'dashboard'])->name('dashboard');
        Route::get('/history', [TeacherDashboardController::class, 'history'])->name('history');

        Route::get('/exams', [TeacherExamController::class, 'index'])->name('exams.index');
        Route::post('/exams', [TeacherExamController::class, 'store'])->name('exams.store');
        Route::patch('/exams/{exam}/schedule', [TeacherExamController::class, 'updateSchedule'])->name('exams.schedule');
        Route::post('/exams/{exam}/publish', [TeacherExamController::class, 'publish'])->name('exams.publish');
        Route::post('/exams/{exam}/draft', [TeacherExamController::class, 'setDraft'])->name('exams.draft');
        Route::get('/exams/{exam}/questions', [TeacherExamController::class, 'questions'])->name('exams.questions');
        Route::get('/exams/{exam}/participants', [TeacherExamController::class, 'participants'])->name('exams.participants');

        Route::get('/students', [TeacherExamController::class, 'students'])->name('students.index');
        Route::get('/participants', [TeacherExamController::class, 'participantsOverview'])->name('participants.index');
        Route::get('/monitoring', [TeacherExamController::class, 'monitoring'])->name('monitoring');
    });
