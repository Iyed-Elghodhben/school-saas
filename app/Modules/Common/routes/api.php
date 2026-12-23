<?php

use App\Modules\Common\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

// Public auth routes — no token needed
Route::prefix('v1/auth')->group(function () {
    Route::post('login',   [AuthController::class, 'login']);
    Route::post('refresh', [AuthController::class, 'refresh'])->middleware('auth:api');
    Route::post('logout',  [AuthController::class, 'logout'])->middleware('auth:api');
    Route::get('me',              [AuthController::class, 'me'])->middleware('auth:api');
    Route::put('profile',         [AuthController::class, 'updateProfile'])->middleware('auth:api');
    Route::post('change-password',[AuthController::class, 'changePassword'])->middleware('auth:api');
});
