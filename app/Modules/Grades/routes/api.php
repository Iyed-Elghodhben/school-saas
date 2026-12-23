<?php

use App\Modules\Grades\Http\Controllers\ExamController;
use App\Modules\Grades\Http\Controllers\ExamTypeController;
use App\Modules\Grades\Http\Controllers\GradeController;
use App\Modules\Grades\Http\Controllers\ReportCardController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(['auth:api', 'school.tenant'])->group(function () {

    // ── Exam types (director only) ────────────────────────────────────────────
    Route::middleware('role:director')->group(function () {
        Route::get('exam-types',        [ExamTypeController::class, 'index']);
        Route::post('exam-types',       [ExamTypeController::class, 'store']);
        Route::put('exam-types/{id}',   [ExamTypeController::class, 'update']);
        Route::delete('exam-types/{id}',[ExamTypeController::class, 'destroy']);
    });

    // ── Exams (director creates, teacher grades) ──────────────────────────────
    Route::middleware('role:director,secretary')->group(function () {
        Route::post('exams',       [ExamController::class, 'store']);
        Route::put('exams/{id}',   [ExamController::class, 'update']);
        Route::delete('exams/{id}',[ExamController::class, 'destroy']);
    });

    Route::middleware('role:director,secretary,teacher')->group(function () {
        Route::get('exams',      [ExamController::class, 'index']);
        Route::get('exams/{id}', [ExamController::class, 'show']);
        Route::post('exams/{examId}/grades',        [ExamController::class, 'batchGrade']);
        Route::post('exams/{examId}/grades/import', [ExamController::class, 'importGrades']);
    });

    // ── Student grades summary ────────────────────────────────────────────────
    Route::middleware('role:director,secretary,teacher')->group(function () {
        Route::get('grades/students/{studentId}', [GradeController::class, 'studentGrades']);
    });

    // ── Report cards (director generates and publishes) ───────────────────────
    Route::middleware('role:director')->group(function () {
        Route::post('report-cards/generate',        [ReportCardController::class, 'generate']);
        Route::patch('report-cards/{id}/publish',   [ReportCardController::class, 'publish']);
        Route::post('report-cards/{id}/send-email', [ReportCardController::class, 'sendEmail']);
    });

    Route::middleware('role:director,secretary,teacher')->group(function () {
        Route::get('report-cards/{id}/pdf', [ReportCardController::class, 'pdf']);
    });
});
