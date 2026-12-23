<?php

namespace Tests\Feature\Parent;

use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\TimetableSlot;
use App\Modules\Attendance\Models\Attendance;
use App\Modules\Enrollment\Models\AcademicYear;
use App\Modules\Enrollment\Models\Student;
use App\Modules\Finance\Models\FeeStructure;
use App\Modules\Finance\Models\Payment;
use App\Modules\Grades\Models\Exam;
use App\Modules\Grades\Models\ExamType;
use App\Modules\Grades\Models\Grade;
use App\Modules\Grades\Models\ReportCard;
use App\Modules\School\Models\School;
use App\Modules\School\Models\Subject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ParentPortalTest extends TestCase
{
    use RefreshDatabase;

    private function makeContext(): array
    {
        $school    = School::factory()->create();
        $director  = User::factory()->director()->create(['school_id' => $school->id]);
        $parent    = User::factory()->parent()->create(['school_id' => $school->id]);
        $student   = Student::factory()->create(['school_id' => $school->id]);
        $year      = AcademicYear::factory()->create(['school_id' => $school->id, 'is_current' => true]);

        return compact('school', 'director', 'parent', 'student', 'year');
    }

    private function linkParent(array $ctx, ?User $parent = null, ?Student $student = null): void
    {
        DB::table('student_parents')->insert([
            'school_id'      => $ctx['school']->id,
            'student_id'     => ($student ?? $ctx['student'])->id,
            'parent_user_id' => ($parent ?? $ctx['parent'])->id,
            'relationship'   => 'parent',
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);
    }

    // ── Management (director) ─────────────────────────────────────────────────

    public function test_director_can_link_parent_to_student(): void
    {
        $ctx = $this->makeContext();

        $this->actingAs($ctx['director'], 'api')
            ->postJson("/v1/students/{$ctx['student']->id}/parents", [
                'parent_user_id' => $ctx['parent']->id,
                'relationship'   => 'père',
            ])
            ->assertCreated();

        $this->assertDatabaseHas('student_parents', [
            'student_id'     => $ctx['student']->id,
            'parent_user_id' => $ctx['parent']->id,
        ]);
    }

    public function test_duplicate_link_rejected(): void
    {
        $ctx = $this->makeContext();
        $this->linkParent($ctx);

        $this->actingAs($ctx['director'], 'api')
            ->postJson("/v1/students/{$ctx['student']->id}/parents", [
                'parent_user_id' => $ctx['parent']->id,
            ])
            ->assertStatus(422);
    }

    public function test_director_can_unlink_parent(): void
    {
        $ctx = $this->makeContext();
        $this->linkParent($ctx);

        $this->actingAs($ctx['director'], 'api')
            ->deleteJson("/v1/students/{$ctx['student']->id}/parents/{$ctx['parent']->id}")
            ->assertOk();

        $this->assertDatabaseMissing('student_parents', [
            'student_id'     => $ctx['student']->id,
            'parent_user_id' => $ctx['parent']->id,
        ]);
    }

    public function test_director_can_list_student_parents(): void
    {
        $ctx = $this->makeContext();
        $this->linkParent($ctx);

        $this->actingAs($ctx['director'], 'api')
            ->getJson("/v1/students/{$ctx['student']->id}/parents")
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_director_can_list_parent_users(): void
    {
        $ctx = $this->makeContext();
        User::factory()->parent()->create(['school_id' => $ctx['school']->id]);

        $this->actingAs($ctx['director'], 'api')
            ->getJson('/v1/parents')
            ->assertOk()
            ->assertJsonCount(2, 'data'); // ctx parent + extra
    }

    // ── Parent portal — access control ────────────────────────────────────────

    public function test_parent_can_list_own_children(): void
    {
        $ctx = $this->makeContext();
        $this->linkParent($ctx);

        $this->actingAs($ctx['parent'], 'api')
            ->getJson('/v1/parent/children')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_parent_cannot_see_unlinked_student(): void
    {
        $ctx     = $this->makeContext();
        $other   = Student::factory()->create(['school_id' => $ctx['school']->id]);
        // parent is NOT linked to $other

        $this->actingAs($ctx['parent'], 'api')
            ->getJson("/v1/parent/children/{$other->id}")
            ->assertStatus(403);
    }

    public function test_director_cannot_access_parent_portal(): void
    {
        $ctx = $this->makeContext();

        $this->actingAs($ctx['director'], 'api')
            ->getJson('/v1/parent/children')
            ->assertStatus(403);
    }

    public function test_parent_can_view_child_profile(): void
    {
        $ctx = $this->makeContext();
        $this->linkParent($ctx);

        $this->actingAs($ctx['parent'], 'api')
            ->getJson("/v1/parent/children/{$ctx['student']->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $ctx['student']->id);
    }

    // ── Parent portal — attendance ────────────────────────────────────────────

    public function test_parent_can_view_child_attendance(): void
    {
        $ctx     = $this->makeContext();
        $this->linkParent($ctx);

        $teacher = User::factory()->teacher()->create(['school_id' => $ctx['school']->id]);
        $subject = Subject::factory()->create(['school_id' => $ctx['school']->id]);
        $class   = SchoolClass::factory()->create([
            'school_id'        => $ctx['school']->id,
            'academic_year_id' => $ctx['year']->id,
        ]);
        $slot = TimetableSlot::factory()->create([
            'school_id'        => $ctx['school']->id,
            'academic_year_id' => $ctx['year']->id,
            'school_class_id'  => $class->id,
            'subject_id'       => $subject->id,
            'teacher_id'       => $teacher->id,
        ]);

        Attendance::factory()->count(4)->create([
            'school_id'         => $ctx['school']->id,
            'timetable_slot_id' => $slot->id,
            'student_id'        => $ctx['student']->id,
        ]);

        $this->actingAs($ctx['parent'], 'api')
            ->getJson("/v1/parent/children/{$ctx['student']->id}/attendance")
            ->assertOk()
            ->assertJsonCount(4, 'data');
    }

    // ── Parent portal — payments ──────────────────────────────────────────────

    public function test_parent_can_view_child_payments(): void
    {
        $ctx = $this->makeContext();
        $this->linkParent($ctx);

        $fee = FeeStructure::factory()->create([
            'school_id'        => $ctx['school']->id,
            'academic_year_id' => $ctx['year']->id,
        ]);

        Payment::factory()->count(3)->create([
            'school_id'        => $ctx['school']->id,
            'student_id'       => $ctx['student']->id,
            'fee_structure_id' => $fee->id,
        ]);

        $this->actingAs($ctx['parent'], 'api')
            ->getJson("/v1/parent/children/{$ctx['student']->id}/payments")
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }

    // ── Parent portal — report cards ──────────────────────────────────────────

    public function test_parent_sees_only_published_report_cards(): void
    {
        $ctx = $this->makeContext();
        $this->linkParent($ctx);

        // Published bulletin
        ReportCard::factory()->create([
            'school_id'        => $ctx['school']->id,
            'student_id'       => $ctx['student']->id,
            'academic_year_id' => $ctx['year']->id,
            'trimester'        => 1,
            'published_at'     => now(),
        ]);
        // Unpublished bulletin — parent must NOT see this
        ReportCard::factory()->create([
            'school_id'        => $ctx['school']->id,
            'student_id'       => $ctx['student']->id,
            'academic_year_id' => $ctx['year']->id,
            'trimester'        => 2,
            'published_at'     => null,
        ]);

        $this->actingAs($ctx['parent'], 'api')
            ->getJson("/v1/parent/children/{$ctx['student']->id}/report-cards")
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    // ── Tenancy ───────────────────────────────────────────────────────────────

    public function test_parent_tenant_isolation(): void
    {
        $ctx         = $this->makeContext();
        $otherSchool = School::factory()->create();
        $otherStudent = Student::factory()->create(['school_id' => $otherSchool->id]);

        // Link our parent to their student in another school (data tampering attempt)
        DB::table('student_parents')->insert([
            'school_id'      => $otherSchool->id,
            'student_id'     => $otherStudent->id,
            'parent_user_id' => $ctx['parent']->id,
            'relationship'   => 'parent',
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);

        $this->linkParent($ctx); // properly link to own school student

        // Parent should only see their own school's child (JWT limits school_id scope)
        $this->actingAs($ctx['parent'], 'api')
            ->getJson('/v1/parent/children')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.school_id', $ctx['school']->id);
    }
}
