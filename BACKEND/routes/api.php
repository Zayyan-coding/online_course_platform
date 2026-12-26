<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\LessonController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/courses', [CourseController::class, 'index']);
    Route::get('/courses/{id}', [CourseController::class, 'show']);

    Route::get('/enrollments', [EnrollmentController::class, 'index']);
    Route::post('/enrollments/{id}/complete', [EnrollmentController::class, 'complete']);
    Route::post('/enrollments/{id}/drop', [EnrollmentController::class, 'drop']);

    Route::middleware('role:instructor')->group(function () {
        Route::post('/courses', [CourseController::class, 'store']);
        Route::put('courses/{id}', [CourseController::class, 'update']);
        Route::delete('/courses/{id}', [CourseController::class, 'destroy']);
        Route::post('/courses/{id}/sections', [CourseController::class, 'addSection']);
        Route::post('/sections/{id}/lessons', [CourseController::class, 'addLesson']);
        Route::delete('/courses/{id}/reviews/{reviewId}', [ReviewController::class, 'destroy']);
    });

    Route::middleware('role:student')->group(function () {
        Route::post('/enrollments', [EnrollmentController::class, 'store']);
        Route::get('/enrollments/{id}/lessons', [LessonController::class, 'index']);
        Route::get('/enrollments/{id}/lessons/{lessonId}', [LessonController::class, 'show']);
        Route::post('/enrollments/{id}/lessons/{lessonId}/complete', [LessonController::class, 'complete']);
        Route::post('/courses/{id}/reviews', [ReviewController::class, 'store']);
    });
});
