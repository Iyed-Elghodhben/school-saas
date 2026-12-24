<?php

use App\Modules\Finance\Models\Payment;
use App\Modules\Platform\Services\SubscriptionService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Marks pending/partial payments past due_date as overdue across all schools
Schedule::call(function () {
    Payment::withoutGlobalScopes()
        ->whereIn('status', ['pending', 'partial'])
        ->where('due_date', '<', now()->toDateString())
        ->update(['status' => 'overdue']);
})->dailyAt('00:05')->name('payments:mark-overdue');

// Suspends schools whose trial window has elapsed (across all tenants)
Schedule::call(fn () => app(SubscriptionService::class)->expireTrials())
    ->dailyAt('00:10')
    ->name('platform:expire-trials');
