<?php

namespace App\Modules\Communication\Providers;

use App\Modules\Attendance\Events\StudentMarkedAbsent;
use App\Modules\Communication\Listeners\NotifyParentsOfAbsence;
use App\Modules\Communication\Listeners\NotifyParentsOfOverduePayment;
use App\Modules\Communication\Listeners\NotifyParentsOfReportCard;
use App\Modules\Finance\Events\PaymentOverdue;
use App\Modules\Grades\Events\ReportCardPublished;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Wires domain events from the business modules (Finance / Attendance / Grades)
 * to Communication's notification listeners. The emitting modules stay unaware
 * of Communication — all coupling is inverted here.
 */
class CommunicationServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(PaymentOverdue::class, NotifyParentsOfOverduePayment::class);
        Event::listen(StudentMarkedAbsent::class, NotifyParentsOfAbsence::class);
        Event::listen(ReportCardPublished::class, NotifyParentsOfReportCard::class);
    }
}
