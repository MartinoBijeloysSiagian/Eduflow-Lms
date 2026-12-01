<?php

use App\Http\Controllers\Api\V1\AssignmentController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ClassroomController;
use App\Http\Controllers\Api\V1\CommentController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\MaterialController;
use App\Http\Controllers\Api\V1\SubmissionController;
use App\Http\Controllers\Api\V1\TopicController;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::get('/health', fn (): JsonResponse => response()->json([
        'status' => 'ok',
        'service' => 'EduFlow LMS API',
        'version' => 'v1',
    ]))->name('health');

    Route::post('/auth/register', [AuthController::class, 'register'])->name('auth.register');
    Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');
    Route::post('/auth/email-code', [AuthController::class, 'sendEmailCode'])
        ->middleware('throttle:5,1')
        ->name('auth.email-code');
    Route::post('/auth/email-verify', [AuthController::class, 'verifyEmailCode'])
        ->middleware('throttle:10,1')
        ->name('auth.email-verify');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::put('/profile', [AuthController::class, 'updateProfile'])->name('profile.update');

        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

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

                Route::post('/materials', [MaterialController::class, 'store'])->name('materials.store');
                Route::put('/materials/{material}', [MaterialController::class, 'update'])->name('materials.update');
                Route::delete('/materials/{material}', [MaterialController::class, 'destroy'])->name('materials.destroy');

                Route::post('/assignments', [AssignmentController::class, 'store'])->name('assignments.store');
                Route::put('/assignments/{assignment}', [AssignmentController::class, 'update'])->name('assignments.update');
                Route::delete('/assignments/{assignment}', [AssignmentController::class, 'destroy'])->name('assignments.destroy');
                Route::get('/assignments/{assignment}/submissions', [AssignmentController::class, 'submissions'])
                    ->whereNumber('assignment')
                    ->name('assignments.submissions');
                Route::post('/assignments/{assignment}/submissions/{submission}/grade', [SubmissionController::class, 'grade'])
                    ->whereNumber(['assignment', 'submission'])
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

                Route::get('/assignments/{assignment}', [AssignmentController::class, 'show'])
                    ->whereNumber('assignment')
                    ->name('assignments.show');
                Route::post('/assignments/{assignment}/submit', [SubmissionController::class, 'submit'])
                    ->whereNumber('assignment')
                    ->name('submissions.submit');
                Route::post('/assignments/{assignment}/unsubmit', [SubmissionController::class, 'unsubmit'])
                    ->whereNumber('assignment')
                    ->name('submissions.unsubmit');

                Route::post('/comments', [CommentController::class, 'store'])->name('comments.store');
                Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');
            });
        });
    });
});
