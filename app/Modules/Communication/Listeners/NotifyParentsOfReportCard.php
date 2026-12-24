<?php

namespace App\Modules\Communication\Listeners;

use App\Modules\Communication\Services\NotificationService;
use App\Modules\Grades\Events\ReportCardPublished;
use Illuminate\Contracts\Queue\ShouldQueue;

class NotifyParentsOfReportCard implements ShouldQueue
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function handle(ReportCardPublished $event): void
    {
        $student = $event->card->loadMissing('student')->student;
        if ($student === null) {
            return;
        }

        $this->notifications->notifyStudentParents($student, 'report_card', [
            'title' => __('Communication::communication.notif_report_card_title'),
            'body'  => __('Communication::communication.notif_report_card_body', [
                'name'      => $student->fullName(),
                'trimester' => $event->card->trimester,
            ]),
            'data'  => ['report_card_id' => $event->card->id, 'student_id' => $student->id],
        ]);
    }
}
