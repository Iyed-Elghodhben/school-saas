<?php

use App\Modules\School\Http\Controllers\SchoolController;
use App\Modules\School\Http\Controllers\StaffController;
use App\Modules\School\Http\Controllers\StaffLeaveController;
use App\Modules\School\Http\Controllers\SubjectController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:api', 'school.tenant'])->prefix('v1')->group(function () {

    // ── School profile ────────────────────────────────────────────────────────
    Route::get('school', [SchoolController::class, 'show']);
    Route::put('school', [SchoolController::class, 'update']);

    // ── Subjects ──────────────────────────────────────────────────────────────
    Route::middleware('role:director,secretary,teacher')->group(function () {
        Route::get('subjects', [SubjectController::class, 'index']);
    });
    Route::middleware('role:director')->group(function () {
        Route::post('subjects',        [SubjectController::class, 'store']);
        Route::put('subjects/{id}',    [SubjectController::class, 'update']);
        Route::delete('subjects/{id}', [SubjectController::class, 'destroy']);
    });

    // ── Staff ─────────────────────────────────────────────────────────────────
    Route::middleware('role:director')->group(function () {
        Route::get('staff',              [StaffController::class, 'index']);
        Route::post('staff',             [StaffController::class, 'store']);
        Route::get('staff/{id}',         [StaffController::class, 'show']);
        Route::put('staff/{id}',         [StaffController::class, 'update']);
        Route::delete('staff/{id}',      [StaffController::class, 'destroy']);

        Route::get('staff/{staffId}/leaves',                    [StaffLeaveController::class, 'index']);
        Route::post('staff/{staffId}/leaves',                   [StaffLeaveController::class, 'store']);
        Route::patch('staff/{staffId}/leaves/{leaveId}/review', [StaffLeaveController::class, 'review']);
        Route::delete('staff/{staffId}/leaves/{leaveId}',       [StaffLeaveController::class, 'destroy']);
    });
});
