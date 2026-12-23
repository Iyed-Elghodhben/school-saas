<?php

use App\Modules\Enrollment\Http\Controllers\AcademicYearController;
use App\Modules\Enrollment\Http\Controllers\EnrollmentController;
use App\Modules\Enrollment\Http\Controllers\StudentController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:api', 'school.tenant'])->prefix('v1')->group(function () {

    // Academic years
    Route::get('academic-years',                        [AcademicYearController::class, 'index']);
    Route::post('academic-years',                       [AcademicYearController::class, 'store']);
    Route::patch('academic-years/{id}/set-current',     [AcademicYearController::class, 'setCurrent']);
    Route::put('academic-years/{id}',                   [AcademicYearController::class, 'update']);
    Route::delete('academic-years/{id}',                [AcademicYearController::class, 'destroy']);

    // Students
    Route::get('students',              [StudentController::class, 'index']);
    Route::post('students',             [StudentController::class, 'store']);
    Route::get('students/{id}',         [StudentController::class, 'show']);
    Route::put('students/{id}',         [StudentController::class, 'update']);
    Route::delete('students/{id}',      [StudentController::class, 'destroy']);

    // Enrollments
    Route::get('enrollments',           [EnrollmentController::class, 'index']);
    Route::post('enrollments',          [EnrollmentController::class, 'store']);
    Route::patch('enrollments/{id}/status', [EnrollmentController::class, 'updateStatus']);
});
