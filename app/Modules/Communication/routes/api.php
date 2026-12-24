<?php

use App\Modules\Communication\Http\Controllers\AnnouncementController;
use App\Modules\Communication\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(['auth:api', 'school.tenant'])->group(function () {

    // ── Announcements ───────────────────────────────────────────────────────────
    // Publishing is staff-only; reading / marking-read is for any addressed user.
    Route::middleware('role:director,secretary')->group(function () {
        Route::get('announcements',  [AnnouncementController::class, 'index']);
        Route::post('announcements', [AnnouncementController::class, 'store']);
    });

    Route::get('announcements/{id}',        [AnnouncementController::class, 'show']);
    Route::patch('announcements/{id}/read', [AnnouncementController::class, 'markRead']);

    // ── Notifications (in-app centre) — every authenticated user, own records ────
    Route::get('notifications',                 [NotificationController::class, 'index']);
    Route::get('notifications/unread-count',     [NotificationController::class, 'unreadCount']);
    Route::patch('notifications/read-all',       [NotificationController::class, 'markAllRead']);
    Route::patch('notifications/{id}/read',      [NotificationController::class, 'markRead']);
});
