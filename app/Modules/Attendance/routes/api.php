<?php

use App\Modules\Attendance\Http\Controllers\AttendanceController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(['auth:api', 'school.tenant'])->group(function () {

    // Roll-call & slot view (teacher + director + secretary)
    Route::middleware('role:director,secretary,teacher')->group(function () {
        Route::post('attendance/slots/{slotId}/roll-call', [AttendanceController::class, 'rollCall']);
        Route::get('attendance/slots/{slotId}',            [AttendanceController::class, 'slotAttendance']);
        Route::get('attendance/students/{studentId}',      [AttendanceController::class, 'studentAttendance']);
    });

    // Justify & reports (director + secretary)
    Route::middleware('role:director,secretary')->group(function () {
        Route::patch('attendance/{id}/justify', [AttendanceController::class, 'justify']);
        Route::get('attendance/reports',        [AttendanceController::class, 'report']);
        Route::get('attendance/at-risk',        [AttendanceController::class, 'atRisk']);
    });
});
