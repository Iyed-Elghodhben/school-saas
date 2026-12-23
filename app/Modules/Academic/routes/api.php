<?php

use App\Modules\Academic\Http\Controllers\ClassController;
use App\Modules\Academic\Http\Controllers\RoomController;
use App\Modules\Academic\Http\Controllers\TimetableController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(['auth:api', 'school.tenant'])->group(function () {

    // ── Classes (director + secretary) ──────────────────────────────────────
    Route::middleware('role:director,secretary')->group(function () {
        Route::get('classes',                              [ClassController::class, 'index']);
        Route::post('classes',                             [ClassController::class, 'store']);
        Route::post('classes/{id}/students',               [ClassController::class, 'assignStudents']);
        Route::delete('classes/{id}/students/{studentId}', [ClassController::class, 'removeStudent']);
    });

    // ── Classes (director only for write) ────────────────────────────────────
    Route::middleware('role:director')->group(function () {
        Route::put('classes/{id}',                         [ClassController::class, 'update']);
        Route::delete('classes/{id}',                      [ClassController::class, 'destroy']);
    });

    // ── Read access (director, secretary, teacher) ───────────────────────────
    Route::middleware('role:director,secretary,teacher')->group(function () {
        Route::get('classes/{id}',          [ClassController::class, 'show']);
        Route::get('classes/{id}/students', [ClassController::class, 'students']);
    });

    // ── Unassigned students helper ────────────────────────────────────────────
    Route::middleware('role:director,secretary')->group(function () {
        Route::get('students/unassigned', [ClassController::class, 'unassignedStudents']);
    });

    // ── Rooms (director manages, all staff read) ──────────────────────────────
    Route::middleware('role:director,secretary,teacher')->group(function () {
        Route::get('rooms',                              [RoomController::class, 'index']);
        Route::get('rooms/{id}',                         [RoomController::class, 'show']);
        Route::get('rooms/{roomId}/bookings',            [RoomController::class, 'bookings']);
        Route::post('rooms/{roomId}/bookings',           [RoomController::class, 'storeBooking']);
        Route::delete('rooms/{roomId}/bookings/{bookingId}', [RoomController::class, 'destroyBooking']);
    });
    Route::middleware('role:director')->group(function () {
        Route::post('rooms',       [RoomController::class, 'store']);
        Route::put('rooms/{id}',   [RoomController::class, 'update']);
        Route::delete('rooms/{id}',[RoomController::class, 'destroy']);
    });

    // ── Timetable slots ───────────────────────────────────────────────────────
    Route::middleware('role:director,secretary,teacher')->group(function () {
        Route::get('timetable',               [TimetableController::class, 'index']);
        Route::get('timetable/{id}',          [TimetableController::class, 'show']);
        Route::post('timetable/conflicts',    [TimetableController::class, 'checkConflicts']);
        Route::get('timetable/export/pdf',    [TimetableController::class, 'exportPdf']);
    });
    Route::middleware('role:director,secretary')->group(function () {
        Route::post('timetable',       [TimetableController::class, 'store']);
        Route::put('timetable/{id}',   [TimetableController::class, 'update']);
        Route::delete('timetable/{id}',[TimetableController::class, 'destroy']);
    });
});
