<?php

use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClassroomController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmailLoginController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SocialAuthController;
use App\Http\Controllers\SubmissionController;
use App\Http\Controllers\TopicController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('dashboard');
    }

    return view('auth.login');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');

    Route::post('/login/email-code', [EmailLoginController::class, 'sendCode'])
        ->middleware('throttle:5,1')
        ->name('login.email.send');
    Route::get('/login/email-verify', [EmailLoginController::class, 'showVerifyForm'])->name('login.email.verify');
    Route::post('/login/email-verify', [EmailLoginController::class, 'verifyOtp'])
        ->middleware('throttle:10,1')
        ->name('login.email.verify.store');
    Route::get('/login/magic', [EmailLoginController::class, 'verifyMagicLink'])->name('login.email.magic');

    Route::get('/auth/google/redirect', [SocialAuthController::class, 'redirectToGoogle'])->name('auth.google.redirect');
    Route::get('/auth/google/callback', [SocialAuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/classes', [ClassroomController::class, 'index'])->name('classes.index');
    Route::post('/classes', [ClassroomController::class, 'store'])->name('classes.store');
    Route::post('/classes/join', [ClassroomController::class, 'join'])->name('classes.join');

    Route::prefix('classes/{classroom}')->group(function (): void {
        Route::middleware('class.teacher')->group(function (): void {
            Route::put('/', [ClassroomController::class, 'update'])->name('classes.update');
            Route::delete('/', [ClassroomController::class, 'destroy'])->name('classes.destroy');

            Route::post('/topics', [TopicController::class, 'store'])->name('topics.store');
            Route::put('/topics/{topic}', [TopicController::class, 'update'])->name('topics.update');
            Route::delete('/topics/{topic}', [TopicController::class, 'destroy'])->name('topics.destroy');

            Route::get('/materials/create', [MaterialController::class, 'create'])->name('materials.create');
            Route::post('/materials', [MaterialController::class, 'store'])->name('materials.store');
            Route::get('/materials/{material}/edit', [MaterialController::class, 'edit'])->name('materials.edit');
            Route::put('/materials/{material}', [MaterialController::class, 'update'])->name('materials.update');
            Route::delete('/materials/{material}', [MaterialController::class, 'destroy'])->name('materials.destroy');

            Route::get('/assignments/create', [AssignmentController::class, 'create'])->name('assignments.create');
            Route::post('/assignments', [AssignmentController::class, 'store'])->name('assignments.store');
            Route::get('/assignments/{assignment}/edit', [AssignmentController::class, 'edit'])->name('assignments.edit');
            Route::put('/assignments/{assignment}', [AssignmentController::class, 'update'])->name('assignments.update');
            Route::delete('/assignments/{assignment}', [AssignmentController::class, 'destroy'])->name('assignments.destroy');

            Route::get('/assignments/{assignment}/grade', [AssignmentController::class, 'gradeIndex'])->name('assignments.grade');
            Route::post('/assignments/{assignment}/submissions/{submission}/grade', [SubmissionController::class, 'grade'])
                ->name('submissions.grade');
        });

        Route::middleware('class.member')->group(function (): void {
            Route::get('/', [ClassroomController::class, 'show'])->name('classes.show');

            Route::get('/materials/{material}', [MaterialController::class, 'show'])
                ->whereNumber('material')
                ->name('materials.show');
            Route::post('/materials/{material}/toggle-progress', [MaterialController::class, 'toggleProgress'])
                ->whereNumber('material')
                ->name('materials.toggle-progress');
            Route::get('/materials/{material}/attachments/{index}', [MaterialController::class, 'attachment'])
                ->whereNumber(['material', 'index'])
                ->name('materials.attachments.show');

            Route::get('/assignments/{assignment}', [AssignmentController::class, 'show'])
                ->whereNumber('assignment')
                ->name('assignments.show');
            Route::get('/assignments/{assignment}/attachments/{index}', [AssignmentController::class, 'attachment'])
                ->whereNumber(['assignment', 'index'])
                ->name('assignments.attachments.show');

            Route::post('/assignments/{assignment}/submit', [SubmissionController::class, 'submit'])
                ->whereNumber('assignment')
                ->name('submissions.submit');
            Route::post('/assignments/{assignment}/unsubmit', [SubmissionController::class, 'unsubmit'])
                ->whereNumber('assignment')
                ->name('submissions.unsubmit');
            Route::get('/assignments/{assignment}/submissions/{submission}/files/{index}', [SubmissionController::class, 'file'])
                ->whereNumber(['assignment', 'submission', 'index'])
                ->name('submissions.files.show');

            Route::post('/comments', [CommentController::class, 'store'])->name('comments.store');
            Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');
        });
    });
});
