<?php

use App\Modules\Library\Http\Controllers\BookController;
use App\Modules\Library\Http\Controllers\BookLoanController;
use App\Modules\Library\Http\Controllers\BookReservationController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(['auth:api', 'school.tenant'])->group(function () {

    // ── Books — all staff read, director/secretary write ─────────────────────
    Route::middleware('role:director,secretary,teacher')->group(function () {
        Route::get('library/books',        [BookController::class, 'index']);
        Route::get('library/books/{id}',   [BookController::class, 'show']);
        Route::get('library/stats',        [BookController::class, 'stats']);
    });

    Route::middleware('role:director,secretary')->group(function () {
        Route::post('library/books',           [BookController::class, 'store']);
        Route::put('library/books/{id}',       [BookController::class, 'update']);
        Route::delete('library/books/{id}',    [BookController::class, 'destroy']);
    });

    // ── Loans ─────────────────────────────────────────────────────────────────
    Route::middleware('role:director,secretary')->group(function () {
        Route::get('library/loans',            [BookLoanController::class, 'index']);
        Route::post('library/loans',           [BookLoanController::class, 'store']);
        Route::get('library/loans/{id}',       [BookLoanController::class, 'show']);
        Route::patch('library/loans/{id}/return', [BookLoanController::class, 'return']);
    });

    // ── Reservations ──────────────────────────────────────────────────────────
    Route::middleware('role:director,secretary,teacher')->group(function () {
        Route::get('library/reservations',              [BookReservationController::class, 'index']);
        Route::post('library/reservations',             [BookReservationController::class, 'store']);
        Route::patch('library/reservations/{id}/cancel',[BookReservationController::class, 'cancel']);
    });
});
