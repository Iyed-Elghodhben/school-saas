<?php

namespace App\Modules\Communication\Listeners;

use App\Modules\Attendance\Events\StudentMarkedAbsent;
use App\Modules\Communication\Services\NotificationService;
use App\Modules\Enrollment\Models\Student;
use Illuminate\Contracts\Queue\ShouldQueue;

class NotifyParentsOfAbsence implements ShouldQueue
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function handle(StudentMarkedAbsent $event): void
    {
        $student = Student::find($event->studentId);
        if ($student === null) {
            return;
        }

        $this->notifications->notifyStudentParents($student, 'absence', [
            'title' => __('Communication::communication.notif_absence_title'),
            'body'  => __('Communication::communication.notif_absence_body', [
                'name' => $student->fullName(),
                'date' => $event->date,
            ]),
            'data'  => ['student_id' => $student->id, 'date' => $event->date],
        ]);
    }
}
