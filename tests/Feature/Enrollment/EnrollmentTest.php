<?php

namespace Tests\Feature\Enrollment;

use App\Models\User;
use App\Modules\Enrollment\Models\AcademicYear;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Enrollment\Models\Student;
use App\Modules\School\Models\School;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnrollmentTest extends TestCase
{
    use RefreshDatabase;

    private function makeFixtures(): array
    {
        $school   = School::factory()->create();
        $director = User::factory()->director()->create(['school_id' => $school->id]);
        $year     = AcademicYear::factory()->current()->create(['school_id' => $school->id]);
        $student  = Student::factory()->create(['school_id' => $school->id]);
        return [$school, $director, $year, $student];
    }

    // ── Create enrollment ─────────────────────────────────────────────────────

    public function test_director_can_enroll_student(): void
    {
        [$school, $director, $year, $student] = $this->makeFixtures();

        $this->actingAs($director, 'api')
            ->postJson('/v1/enrollments', [
                'student_id'       => $student->id,
                'academic_year_id' => $year->id,
            ])
            ->assertCreated()
            ->assertJsonPath('status.message', 'enrolled')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.school_id', $school->id);

        $this->assertDatabaseHas('enrollments', [
            'student_id'       => $student->id,
            'academic_year_id' => $year->id,
            'school_id'        => $school->id,
        ]);
    }

    public function test_teacher_cannot_enroll_student(): void
    {
        $school  = School::factory()->create();
        $teacher = User::factory()->teacher()->create(['school_id' => $school->id]);
        $year    = AcademicYear::factory()->create(['school_id' => $school->id]);
        $student = Student::factory()->create(['school_id' => $school->id]);

        $this->actingAs($teacher, 'api')
            ->postJson('/v1/enrollments', [
                'student_id'       => $student->id,
                'academic_year_id' => $year->id,
            ])
            ->assertForbidden();
    }

    public function test_duplicate_enrollment_is_rejected(): void
    {
        [$school, $director, $year, $student] = $this->makeFixtures();

        Enrollment::factory()->create([
            'school_id'        => $school->id,
            'student_id'       => $student->id,
            'academic_year_id' => $year->id,
        ]);

        $this->actingAs($director, 'api')
            ->postJson('/v1/enrollments', [
                'student_id'       => $student->id,
                'academic_year_id' => $year->id,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('status.message', 'student_already_enrolled');
    }

    public function test_enrollment_requires_valid_student_id(): void
    {
        [, $director, $year] = $this->makeFixtures();

        $this->actingAs($director, 'api')
            ->postJson('/v1/enrollments', [
                'student_id'       => 99999,
                'academic_year_id' => $year->id,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['student_id']);
    }

    public function test_enrollment_requires_valid_academic_year_id(): void
    {
        [, $director, , $student] = $this->makeFixtures();

        $this->actingAs($director, 'api')
            ->postJson('/v1/enrollments', [
                'student_id'       => $student->id,
                'academic_year_id' => 99999,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['academic_year_id']);
    }

    public function test_unauthenticated_cannot_enroll(): void
    {
        $this->postJson('/v1/enrollments', [])->assertUnauthorized();
    }

    // ── List ─────────────────────────────────────────────────────────────────

    public function test_director_can_list_enrollments_with_relations(): void
    {
        [$school, $director, $year, $student] = $this->makeFixtures();

        Enrollment::factory()->create([
            'school_id'        => $school->id,
            'student_id'       => $student->id,
            'academic_year_id' => $year->id,
        ]);

        $this->actingAs($director, 'api')
            ->getJson('/v1/enrollments')
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonStructure(['data' => ['data' => [['id', 'student', 'academic_year', 'status']]]]);
    }

    public function test_filter_enrollments_by_status(): void
    {
        [$school, $director, $year] = $this->makeFixtures();
        $students = Student::factory()->count(3)->create(['school_id' => $school->id]);

        Enrollment::factory()->create(['school_id' => $school->id, 'student_id' => $students[0]->id, 'academic_year_id' => $year->id, 'status' => 'active']);
        Enrollment::factory()->create(['school_id' => $school->id, 'student_id' => $students[1]->id, 'academic_year_id' => $year->id, 'status' => 'pending']);
        Enrollment::factory()->create(['school_id' => $school->id, 'student_id' => $students[2]->id, 'academic_year_id' => $year->id, 'status' => 'rejected']);

        $this->actingAs($director, 'api')
            ->getJson('/v1/enrollments?status=active')
            ->assertOk()
            ->assertJsonPath('data.total', 1);
    }

    public function test_tenancy_only_returns_own_school_enrollments(): void
    {
        [$school, $director, $year, $student] = $this->makeFixtures();
        Enrollment::factory()->create(['school_id' => $school->id, 'student_id' => $student->id, 'academic_year_id' => $year->id]);

        $otherSchool   = School::factory()->create();
        $otherYear     = AcademicYear::factory()->create(['school_id' => $otherSchool->id]);
        $otherStudents = Student::factory()->count(5)->create(['school_id' => $otherSchool->id]);
        foreach ($otherStudents as $s) {
            Enrollment::factory()->create(['school_id' => $otherSchool->id, 'student_id' => $s->id, 'academic_year_id' => $otherYear->id]);
        }

        $this->actingAs($director, 'api')
            ->getJson('/v1/enrollments')
            ->assertOk()
            ->assertJsonPath('data.total', 1);
    }

    // ── Update status ─────────────────────────────────────────────────────────

    public function test_director_can_activate_enrollment(): void
    {
        [$school, $director, $year, $student] = $this->makeFixtures();
        $enrollment = Enrollment::factory()->create([
            'school_id'        => $school->id,
            'student_id'       => $student->id,
            'academic_year_id' => $year->id,
            'status'           => 'pending',
        ]);

        $this->actingAs($director, 'api')
            ->patchJson("/v1/enrollments/{$enrollment->id}/status", ['status' => 'active'])
            ->assertOk()
            ->assertJsonPath('data.status', 'active');

        $this->assertDatabaseHas('enrollments', ['id' => $enrollment->id, 'status' => 'active']);
    }

    public function test_invalid_status_is_rejected(): void
    {
        [$school, $director, $year, $student] = $this->makeFixtures();
        $enrollment = Enrollment::factory()->create([
            'school_id'        => $school->id,
            'student_id'       => $student->id,
            'academic_year_id' => $year->id,
        ]);

        $this->actingAs($director, 'api')
            ->patchJson("/v1/enrollments/{$enrollment->id}/status", ['status' => 'graduated'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    public function test_cannot_update_enrollment_from_another_school(): void
    {
        [, $director] = $this->makeFixtures();

        $otherSchool  = School::factory()->create();
        $otherYear    = AcademicYear::factory()->create(['school_id' => $otherSchool->id]);
        $otherStudent = Student::factory()->create(['school_id' => $otherSchool->id]);
        $otherEnroll  = Enrollment::factory()->create([
            'school_id'        => $otherSchool->id,
            'student_id'       => $otherStudent->id,
            'academic_year_id' => $otherYear->id,
        ]);

        $this->actingAs($director, 'api')
            ->patchJson("/v1/enrollments/{$otherEnroll->id}/status", ['status' => 'active'])
            ->assertNotFound();
    }
}
