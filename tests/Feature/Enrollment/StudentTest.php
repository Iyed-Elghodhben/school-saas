<?php

namespace Tests\Feature\Enrollment;

use App\Models\User;
use App\Modules\Enrollment\Models\Student;
use App\Modules\School\Models\School;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentTest extends TestCase
{
    use RefreshDatabase;

    private function makeSchoolWithDirector(): array
    {
        $school   = School::factory()->create();
        $director = User::factory()->director()->create(['school_id' => $school->id]);
        return [$school, $director];
    }

    // ── List ─────────────────────────────────────────────────────────────────

    public function test_director_can_list_students(): void
    {
        [$school, $director] = $this->makeSchoolWithDirector();
        Student::factory()->count(5)->create(['school_id' => $school->id]);

        $this->actingAs($director, 'api')
            ->getJson('/v1/students')
            ->assertOk()
            ->assertJsonPath('data.total', 5);
    }

    public function test_teacher_can_list_students(): void
    {
        $school  = School::factory()->create();
        $teacher = User::factory()->teacher()->create(['school_id' => $school->id]);
        Student::factory()->count(3)->create(['school_id' => $school->id]);

        $this->actingAs($teacher, 'api')
            ->getJson('/v1/students')
            ->assertOk()
            ->assertJsonPath('data.total', 3);
    }

    public function test_unauthenticated_cannot_list_students(): void
    {
        $this->getJson('/v1/students')->assertUnauthorized();
    }

    public function test_tenancy_only_returns_own_school_students(): void
    {
        [$school, $director] = $this->makeSchoolWithDirector();
        Student::factory()->count(3)->create(['school_id' => $school->id]);

        $otherSchool = School::factory()->create();
        Student::factory()->count(10)->create(['school_id' => $otherSchool->id]);

        $this->actingAs($director, 'api')
            ->getJson('/v1/students')
            ->assertOk()
            ->assertJsonPath('data.total', 3);
    }

    public function test_search_filters_students_by_name(): void
    {
        [$school, $director] = $this->makeSchoolWithDirector();
        Student::factory()->create(['school_id' => $school->id, 'first_name' => 'Ahmed', 'last_name' => 'Karim']);
        Student::factory()->count(4)->create(['school_id' => $school->id]);

        $this->actingAs($director, 'api')
            ->getJson('/v1/students?search=Ahmed')
            ->assertOk()
            ->assertJsonPath('data.total', 1);
    }

    public function test_filter_by_gender(): void
    {
        [$school, $director] = $this->makeSchoolWithDirector();
        Student::factory()->count(3)->create(['school_id' => $school->id, 'gender' => 'male']);
        Student::factory()->count(2)->create(['school_id' => $school->id, 'gender' => 'female']);

        $this->actingAs($director, 'api')
            ->getJson('/v1/students?gender=male')
            ->assertOk()
            ->assertJsonPath('data.total', 3);
    }

    // ── Create ────────────────────────────────────────────────────────────────

    public function test_director_can_create_student(): void
    {
        [$school, $director] = $this->makeSchoolWithDirector();

        $this->actingAs($director, 'api')
            ->postJson('/v1/students', [
                'first_name'   => 'Ahmed',
                'last_name'    => 'Ben Ali',
                'gender'       => 'male',
                'parent_phone' => '+21620000001',
            ])
            ->assertCreated()
            ->assertJsonPath('data.first_name', 'Ahmed')
            ->assertJsonPath('data.school_id', $school->id);

        $this->assertDatabaseHas('students', [
            'first_name' => 'Ahmed',
            'last_name'  => 'Ben Ali',
            'school_id'  => $school->id,
        ]);
    }

    public function test_teacher_cannot_create_student(): void
    {
        $school  = School::factory()->create();
        $teacher = User::factory()->teacher()->create(['school_id' => $school->id]);

        $this->actingAs($teacher, 'api')
            ->postJson('/v1/students', [
                'first_name' => 'Ahmed',
                'last_name'  => 'Ben Ali',
                'gender'     => 'male',
            ])
            ->assertForbidden();
    }

    public function test_validation_requires_first_name_last_name_gender(): void
    {
        [, $director] = $this->makeSchoolWithDirector();

        $this->actingAs($director, 'api')
            ->postJson('/v1/students', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['first_name', 'last_name', 'gender']);
    }

    public function test_gender_must_be_male_or_female(): void
    {
        [, $director] = $this->makeSchoolWithDirector();

        $this->actingAs($director, 'api')
            ->postJson('/v1/students', [
                'first_name' => 'Ahmed',
                'last_name'  => 'Ben Ali',
                'gender'     => 'other',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['gender']);
    }

    // ── Show ─────────────────────────────────────────────────────────────────

    public function test_director_can_view_student_detail(): void
    {
        [$school, $director] = $this->makeSchoolWithDirector();
        $student = Student::factory()->create(['school_id' => $school->id]);

        $this->actingAs($director, 'api')
            ->getJson("/v1/students/{$student->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $student->id)
            ->assertJsonStructure(['data' => ['id', 'first_name', 'last_name', 'enrollments']]);
    }

    public function test_cannot_view_student_from_another_school(): void
    {
        [, $director] = $this->makeSchoolWithDirector();

        $otherSchool = School::factory()->create();
        $otherStudent = Student::factory()->create(['school_id' => $otherSchool->id]);

        $this->actingAs($director, 'api')
            ->getJson("/v1/students/{$otherStudent->id}")
            ->assertNotFound();
    }

    // ── Update ────────────────────────────────────────────────────────────────

    public function test_director_can_update_student(): void
    {
        [$school, $director] = $this->makeSchoolWithDirector();
        $student = Student::factory()->create(['school_id' => $school->id]);

        $this->actingAs($director, 'api')
            ->putJson("/v1/students/{$student->id}", ['first_name' => 'Amine'])
            ->assertOk()
            ->assertJsonPath('data.first_name', 'Amine');

        $this->assertDatabaseHas('students', ['id' => $student->id, 'first_name' => 'Amine']);
    }

    public function test_teacher_cannot_update_student(): void
    {
        $school  = School::factory()->create();
        $teacher = User::factory()->teacher()->create(['school_id' => $school->id]);
        $student = Student::factory()->create(['school_id' => $school->id]);

        $this->actingAs($teacher, 'api')
            ->putJson("/v1/students/{$student->id}", ['first_name' => 'Amine'])
            ->assertForbidden();
    }

    // ── Delete ────────────────────────────────────────────────────────────────

    public function test_director_can_soft_delete_student(): void
    {
        [$school, $director] = $this->makeSchoolWithDirector();
        $student = Student::factory()->create(['school_id' => $school->id]);

        $this->actingAs($director, 'api')
            ->deleteJson("/v1/students/{$student->id}")
            ->assertOk();

        $this->assertSoftDeleted('students', ['id' => $student->id]);
    }

    public function test_deleted_student_not_in_list(): void
    {
        [$school, $director] = $this->makeSchoolWithDirector();
        $student = Student::factory()->create(['school_id' => $school->id]);
        $student->delete();

        $this->actingAs($director, 'api')
            ->getJson('/v1/students')
            ->assertOk()
            ->assertJsonPath('data.total', 0);
    }
}
