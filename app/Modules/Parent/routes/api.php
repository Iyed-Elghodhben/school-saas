<?php

use App\Modules\Parent\Http\Controllers\ParentManagementController;
use App\Modules\Parent\Http\Controllers\ParentPortalController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(['auth:api', 'school.tenant'])->group(function () {

    // ── Parent portal (read-only, role:parent) ────────────────────────────────
    Route::middleware('role:parent')->group(function () {
        Route::get('parent/children',                                          [ParentPortalController::class, 'children']);
        Route::get('parent/children/{id}',                                     [ParentPortalController::class, 'childProfile']);
        Route::get('parent/children/{id}/grades',                              [ParentPortalController::class, 'childGrades']);
        Route::get('parent/children/{id}/attendance',                          [ParentPortalController::class, 'childAttendance']);
        Route::get('parent/children/{id}/timetable',                           [ParentPortalController::class, 'childTimetable']);
        Route::get('parent/children/{id}/payments',                            [ParentPortalController::class, 'childPayments']);
        Route::get('parent/children/{id}/report-cards',                        [ParentPortalController::class, 'childReportCards']);
        Route::get('parent/children/{childId}/report-cards/{cardId}/pdf',      [ParentPortalController::class, 'childReportCardPdf']);
    });

    // ── Parent management (director/secretary) ────────────────────────────────
    Route::middleware('role:director,secretary')->group(function () {
        Route::get('parents',                                                   [ParentManagementController::class, 'listParentUsers']);
        Route::get('students/{studentId}/parents',                              [ParentManagementController::class, 'index']);
        Route::post('students/{studentId}/parents',                             [ParentManagementController::class, 'store']);
        Route::delete('students/{studentId}/parents/{parentId}',                [ParentManagementController::class, 'destroy']);
    });
});
