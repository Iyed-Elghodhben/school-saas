<?php

use App\Modules\Platform\Http\Controllers\PlatformController;
use App\Modules\Platform\Http\Controllers\SchoolAdminController;
use Illuminate\Support\Facades\Route;

/*
 | Platform (super-admin) API. Deliberately OUTSIDE the `school.tenant`
 | middleware: the super-admin operates across all tenants. Access is gated by
 | role:super_admin only.
 */
Route::prefix('v1/admin')->middleware(['auth:api', 'role:super_admin'])->group(function () {

    Route::get('schools',              [SchoolAdminController::class, 'index']);
    Route::post('schools',             [SchoolAdminController::class, 'store']);
    Route::get('schools/{id}',         [SchoolAdminController::class, 'show']);
    Route::patch('schools/{id}/suspend',  [SchoolAdminController::class, 'suspend']);
    Route::patch('schools/{id}/activate', [SchoolAdminController::class, 'activate']);
    Route::patch('schools/{id}/plan',     [SchoolAdminController::class, 'changePlan']);

    Route::get('metrics', [PlatformController::class, 'metrics']);
});
