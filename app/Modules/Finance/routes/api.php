<?php

use App\Modules\Finance\Http\Controllers\FeeStructureController;
use App\Modules\Finance\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:api', 'school.tenant'])->prefix('v1')->group(function () {

    // Fee structures
    Route::get('fee-structures',        [FeeStructureController::class, 'index']);
    Route::post('fee-structures',       [FeeStructureController::class, 'store']);
    Route::get('fee-structures/{id}',   [FeeStructureController::class, 'show']);
    Route::put('fee-structures/{id}',   [FeeStructureController::class, 'update']);
    Route::delete('fee-structures/{id}',[FeeStructureController::class, 'destroy']);

    // Payments
    Route::get('payments',              [PaymentController::class, 'index']);
    Route::post('payments',             [PaymentController::class, 'store']);
    Route::get('payments/stats',        [PaymentController::class, 'stats']);
    Route::get('payments/overdue',      [PaymentController::class, 'overdue']);
    Route::get('payments/overdue-summary', [PaymentController::class, 'overdueSummary']);
    Route::get('payments/export',        [PaymentController::class, 'export']);
    Route::get('payments/monthly',       [PaymentController::class, 'monthly']);
    Route::post('payments/bulk',         [PaymentController::class, 'bulkCreate']);
    Route::get('payments/{id}',          [PaymentController::class, 'show']);
    Route::get('payments/{id}/receipt',  [PaymentController::class, 'receipt']);
    Route::patch('payments/{id}/record', [PaymentController::class, 'record']);
    Route::delete('payments/{id}',       [PaymentController::class, 'destroy']);
});
