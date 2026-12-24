<?php

namespace Tests\Feature\Communication;

use App\Models\User;
use App\Modules\Attendance\Events\StudentMarkedAbsent;
use App\Modules\Enrollment\Models\AcademicYear;
use App\Modules\Enrollment\Models\Student;
use App\Modules\Finance\Events\PaymentOverdue;
use App\Modules\Finance\Models\Payment;
use App\Modules\Finance\Services\PaymentService;
use App\Modules\Grades\Models\ReportCard;
use App\Modules\Grades\Services\GradesService;
use App\Modules\School\Models\School;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class EventNotificationTest extends TestCase
{
    use RefreshDatabase;

    private School $school;
    private Student $student;
    private User $parent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();
        app()->instance('current_school_id', $this->school->id);
        config()->set('communication.whatsapp.enabled', true);
        config()->set('communication.whatsapp.driver', 'log');

        $this->student = Student::factory()->create(['school_id' => $this->school->id]);
        $this->parent  = User::factory()->create(['school_id' => $this->school->id, 'role' => 'parent']);
        $this->parent->linkedStudents()->attach($this->student->id, [
            'school_id'    => $this->school->id,
            'relationship' => 'parent',
        ]);
    }

    public function test_overdue_payment_notifies_parents(): void
    {
        $payment = Payment::factory()->create([
            'school_id'  => $this->school->id,
            'student_id' => $this->student->id,
        ]);

        PaymentOverdue::dispatch($payment);

        $this->assertDatabaseHas('app_notifications', [
            'school_id' => $this->school->id,
            'user_id'   => $this->parent->id,
            'type'      => 'payment_overdue',
        ]);
    }

    public function test_absence_notifies_parents(): void
    {
        StudentMarkedAbsent::dispatch($this->school->id, $this->student->id, '2026-12-23');

        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $this->parent->id,
            'type'    => 'absence',
        ]);
    }

    public function test_publishing_report_card_notifies_parents(): void
    {
        $year = AcademicYear::factory()->create(['school_id' => $this->school->id]);
        $card = ReportCard::factory()->create([
            'school_id'        => $this->school->id,
            'academic_year_id' => $year->id,
            'student_id'       => $this->student->id,
        ]);

        // Through the real service → emits ReportCardPublished → listener notifies.
        app(GradesService::class)->publishReportCard($card);

        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $this->parent->id,
            'type'    => 'report_card',
        ]);
    }

    public function test_mark_overdue_payments_dispatches_event_per_affected_payment(): void
    {
        Event::fake([PaymentOverdue::class]);

        Payment::factory()->create([
            'school_id'  => $this->school->id,
            'student_id' => $this->student->id,
            'status'     => 'pending',
            'due_date'   => now()->subWeek()->toDateString(),
        ]);

        $count = app(PaymentService::class)->markOverduePayments();

        $this->assertSame(1, $count);
        Event::assertDispatched(PaymentOverdue::class, 1);
    }
}
