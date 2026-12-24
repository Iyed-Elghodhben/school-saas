<?php

namespace App\Modules\Communication\Listeners;

use App\Modules\Communication\Services\NotificationService;
use App\Modules\Finance\Events\PaymentOverdue;
use Illuminate\Contracts\Queue\ShouldQueue;

class NotifyParentsOfOverduePayment implements ShouldQueue
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function handle(PaymentOverdue $event): void
    {
        $student = $event->payment->loadMissing('student')->student;
        if ($student === null) {
            return;
        }

        $this->notifications->notifyStudentParents($student, 'payment_overdue', [
            'title' => __('Communication::communication.notif_payment_overdue_title'),
            'body'  => __('Communication::communication.notif_payment_overdue_body', [
                'name' => $student->fullName(),
            ]),
            'data'  => ['payment_id' => $event->payment->id, 'student_id' => $student->id],
        ]);
    }
}
