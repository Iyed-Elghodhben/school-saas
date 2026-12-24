<?php

namespace Tests\Feature\Finance;

use App\Models\User;
use App\Modules\Enrollment\Models\Student;
use App\Modules\Finance\Models\Payment;
use App\Modules\Finance\Services\PaymentService;
use App\Modules\School\Models\School;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The nightly scheduler marks payments overdue across all tenants and must fire
 * PaymentOverdue so parents are notified — without any bound current_school_id
 * (scheduler context).
 */
class OverdueNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('communication.whatsapp.enabled', true);
        config()->set('communication.whatsapp.driver', 'log');
    }

    /** Overdue-eligible payment + a linked parent, in a given school. */
    private function seedSchool(): array
    {
        $school  = School::factory()->create();
        $student = Student::factory()->create(['school_id' => $school->id]);
        $parent  = User::factory()->create(['school_id' => $school->id, 'role' => 'parent']);
        $parent->linkedStudents()->attach($student->id, [
            'school_id'    => $school->id,
            'relationship' => 'parent',
        ]);

        $payment = Payment::factory()->create([
            'school_id'  => $school->id,
            'student_id' => $student->id,
            'status'     => 'pending',
            'due_date'   => now()->subWeek()->toDateString(),
        ]);

        return compact('school', 'parent', 'payment');
    }

    public function test_cross_tenant_overdue_run_notifies_parents_in_every_school(): void
    {
        $a = $this->seedSchool();
        $b = $this->seedSchool();

        // Simulate the scheduler: no current_school_id bound.
        $this->assertFalse(app()->has('current_school_id'));

        $count = app(PaymentService::class)->markOverduePaymentsForAllSchools();

        $this->assertSame(2, $count);

        foreach ([$a, $b] as $ctx) {
            $this->assertSame('overdue', $ctx['payment']->fresh()->status);
            $this->assertDatabaseHas('app_notifications', [
                'school_id' => $ctx['school']->id,
                'user_id'   => $ctx['parent']->id,
                'type'      => 'payment_overdue',
            ]);
        }
    }
}
