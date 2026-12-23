<?php

namespace Tests\Feature\Finance;

use App\Models\User;
use App\Modules\Enrollment\Models\AcademicYear;
use App\Modules\Enrollment\Models\Student;
use App\Modules\Finance\Models\Payment;
use App\Modules\School\Models\School;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private function makeSchool(): array
    {
        $school       = School::factory()->create();
        $director     = User::factory()->director()->create(['school_id' => $school->id]);
        $student      = Student::factory()->create(['school_id' => $school->id]);
        $academicYear = AcademicYear::factory()->create(['school_id' => $school->id]);
        return [$school, $director, $student, $academicYear];
    }

    // ── List ─────────────────────────────────────────────────────────────────

    public function test_director_can_list_payments(): void
    {
        [$school, $director, $student] = $this->makeSchool();
        Payment::factory()->count(4)->create([
            'school_id'  => $school->id,
            'student_id' => $student->id,
        ]);

        $this->actingAs($director, 'api')
            ->getJson('/v1/payments')
            ->assertOk()
            ->assertJsonPath('data.total', 4);
    }

    public function test_unauthenticated_cannot_list_payments(): void
    {
        $this->getJson('/v1/payments')->assertUnauthorized();
    }

    public function test_tenancy_isolates_payments(): void
    {
        [$school, $director, $student] = $this->makeSchool();
        Payment::factory()->count(2)->create([
            'school_id'  => $school->id,
            'student_id' => $student->id,
        ]);

        $other        = School::factory()->create();
        $otherStudent = Student::factory()->create(['school_id' => $other->id]);
        Payment::factory()->count(8)->create([
            'school_id'  => $other->id,
            'student_id' => $otherStudent->id,
        ]);

        $this->actingAs($director, 'api')
            ->getJson('/v1/payments')
            ->assertOk()
            ->assertJsonPath('data.total', 2);
    }

    public function test_filter_payments_by_status(): void
    {
        [$school, $director, $student] = $this->makeSchool();
        Payment::factory()->paid()->count(2)->create(['school_id' => $school->id, 'student_id' => $student->id]);
        Payment::factory()->count(3)->create(['school_id' => $school->id, 'student_id' => $student->id]);

        $this->actingAs($director, 'api')
            ->getJson('/v1/payments?status=paid')
            ->assertOk()
            ->assertJsonPath('data.total', 2);
    }

    // ── Create ────────────────────────────────────────────────────────────────

    public function test_director_can_create_payment(): void
    {
        [$school, $director, $student] = $this->makeSchool();

        $this->actingAs($director, 'api')
            ->postJson('/v1/payments', [
                'student_id' => $student->id,
                'label'      => 'Frais septembre',
                'amount_due' => 400.000,
                'due_date'   => '2026-09-05',
            ])
            ->assertCreated()
            ->assertJsonPath('data.label', 'Frais septembre')
            ->assertJsonPath('data.status', 'pending');

        $this->assertDatabaseHas('payments', [
            'school_id'  => $school->id,
            'student_id' => $student->id,
            'label'      => 'Frais septembre',
        ]);
    }

    public function test_create_payment_validation_fails_without_required_fields(): void
    {
        [$school, $director] = $this->makeSchool();

        $this->actingAs($director, 'api')
            ->postJson('/v1/payments', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['student_id', 'label', 'amount_due', 'due_date']);
    }

    // ── Show ─────────────────────────────────────────────────────────────────

    public function test_director_can_show_payment(): void
    {
        [$school, $director, $student] = $this->makeSchool();
        $payment = Payment::factory()->create([
            'school_id'  => $school->id,
            'student_id' => $student->id,
            'label'      => 'Frais octobre',
        ]);

        $this->actingAs($director, 'api')
            ->getJson("/v1/payments/{$payment->id}")
            ->assertOk()
            ->assertJsonPath('data.label', 'Frais octobre');
    }

    // ── Record Payment ────────────────────────────────────────────────────────

    public function test_director_can_record_full_payment(): void
    {
        [$school, $director, $student] = $this->makeSchool();
        $payment = Payment::factory()->create([
            'school_id'  => $school->id,
            'student_id' => $student->id,
            'amount_due' => 400,
        ]);

        $this->actingAs($director, 'api')
            ->patchJson("/v1/payments/{$payment->id}/record", [
                'amount_paid'    => 400,
                'payment_method' => 'cash',
                'reference'      => 'REC-001',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'paid')
            ->assertJsonPath('data.reference', 'REC-001');

        $this->assertDatabaseHas('payments', [
            'id'             => $payment->id,
            'status'         => 'paid',
            'payment_method' => 'cash',
        ]);
    }

    public function test_partial_payment_sets_status_to_partial(): void
    {
        [$school, $director, $student] = $this->makeSchool();
        $payment = Payment::factory()->create([
            'school_id'  => $school->id,
            'student_id' => $student->id,
            'amount_due' => 400,
        ]);

        $this->actingAs($director, 'api')
            ->patchJson("/v1/payments/{$payment->id}/record", [
                'amount_paid'    => 200,
                'payment_method' => 'bank_transfer',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'partial');
    }

    public function test_record_payment_requires_amount_and_method(): void
    {
        [$school, $director, $student] = $this->makeSchool();
        $payment = Payment::factory()->create([
            'school_id'  => $school->id,
            'student_id' => $student->id,
        ]);

        $this->actingAs($director, 'api')
            ->patchJson("/v1/payments/{$payment->id}/record", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['amount_paid', 'payment_method']);
    }

    // ── Delete ────────────────────────────────────────────────────────────────

    public function test_director_can_delete_payment(): void
    {
        [$school, $director, $student] = $this->makeSchool();
        $payment = Payment::factory()->create([
            'school_id'  => $school->id,
            'student_id' => $student->id,
        ]);

        $this->actingAs($director, 'api')
            ->deleteJson("/v1/payments/{$payment->id}")
            ->assertOk();

        $this->assertSoftDeleted('payments', ['id' => $payment->id]);
    }

    // ── Overdue ───────────────────────────────────────────────────────────────

    public function test_overdue_endpoint_returns_overdue_payments(): void
    {
        [$school, $director, $student] = $this->makeSchool();

        Payment::factory()->overdue()->count(3)->create([
            'school_id'  => $school->id,
            'student_id' => $student->id,
        ]);
        Payment::factory()->paid()->count(2)->create([
            'school_id'  => $school->id,
            'student_id' => $student->id,
        ]);

        $this->actingAs($director, 'api')
            ->getJson('/v1/payments/overdue')
            ->assertOk()
            ->assertJsonPath('data.total', 3);
    }

    public function test_overdue_summary_returns_correct_counts(): void
    {
        [$school, $director, $student] = $this->makeSchool();

        Payment::factory()->overdue()->count(2)->create([
            'school_id'   => $school->id,
            'student_id'  => $student->id,
            'amount_due'  => 300,
            'amount_paid' => 0,
        ]);

        $this->actingAs($director, 'api')
            ->getJson('/v1/payments/overdue-summary')
            ->assertOk()
            ->assertJsonPath('data.overdue_count', 2);
    }

    // ── Stats ─────────────────────────────────────────────────────────────────

    public function test_stats_returns_payment_summary(): void
    {
        [$school, $director, $student] = $this->makeSchool();

        Payment::factory()->paid()->count(2)->create([
            'school_id'  => $school->id,
            'student_id' => $student->id,
        ]);
        Payment::factory()->count(1)->create([
            'school_id'  => $school->id,
            'student_id' => $student->id,
        ]);

        $response = $this->actingAs($director, 'api')
            ->getJson('/v1/payments/stats')
            ->assertOk();

        $response->assertJsonStructure(['data' => [
            'total_payments', 'total_due', 'total_collected',
            'total_outstanding', 'paid_count', 'overdue_count', 'pending_count',
        ]]);

        $this->assertEquals(3, $response->json('data.total_payments'));
        $this->assertEquals(2, $response->json('data.paid_count'));
    }
}
