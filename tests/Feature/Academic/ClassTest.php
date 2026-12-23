<?php

namespace Tests\Feature\Academic;

use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Enrollment\Models\AcademicYear;
use App\Modules\Enrollment\Models\Student;
use App\Modules\School\Models\School;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClassTest extends TestCase
{
    use RefreshDatabase;

    private function makeSchoolWithYear(): array
    {
        $school       = School::factory()->create();
        $director     = User::factory()->director()->create(['school_id' => $school->id]);
        $academicYear = AcademicYear::factory()->create(['school_id' => $school->id]);

        return [$school, $director, $academicYear];
    }

    // ── List ──────────────────────────────────────────────────────────────────

    public function test_director_can_list_classes(): void
    {
        [$school, $director, $year] = $this->makeSchoolWithYear();
        SchoolClass::factory()->count(3)->create(['school_id' => $school->id, 'academic_year_id' => $year->id]);

        $this->actingAs($director, 'api')
            ->getJson('/v1/classes')
            ->assertOk()
            ->assertJsonPath('data.total', 3);
    }

    public function test_filter_by_academic_year(): void
    {
        [$school, $director, $year] = $this->makeSchoolWithYear();
        $otherYear = AcademicYear::factory()->create(['school_id' => $school->id]);

        SchoolClass::factory()->count(2)->create(['school_id' => $school->id, 'academic_year_id' => $year->id]);
        SchoolClass::factory()->count(4)->create(['school_id' => $school->id, 'academic_year_id' => $otherYear->id]);

        $this->actingAs($director, 'api')
            ->getJson("/v1/classes?academic_year_id={$year->id}")
            ->assertOk()
            ->assertJsonPath('data.total', 2);
    }

    // ── Create ────────────────────────────────────────────────────────────────

    public function test_director_can_create_class(): void
    {
        [$school, $director, $year] = $this->makeSchoolWithYear();

        $this->actingAs($director, 'api')
            ->postJson('/v1/classes', [
                'academic_year_id' => $year->id,
                'level'            => '1P',
                'section'          => 'A',
                'name'             => '1ère Primaire A',
                'max_capacity'     => 25,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.level', '1P')
            ->assertJsonPath('data.section', 'A');

        $this->assertDatabaseHas('school_classes', [
            'school_id' => $school->id,
            'level'     => '1P',
            'section'   => 'A',
        ]);
    }

    public function test_invalid_level_rejected(): void
    {
        [$school, $director, $year] = $this->makeSchoolWithYear();

        $this->actingAs($director, 'api')
            ->postJson('/v1/classes', [
                'academic_year_id' => $year->id,
                'level'            => 'INVALID',
                'section'          => 'A',
                'name'             => 'Test',
            ])
            ->assertStatus(422);
    }

    public function test_duplicate_level_section_same_year_rejected(): void
    {
        [$school, $director, $year] = $this->makeSchoolWithYear();
        SchoolClass::factory()->create([
            'school_id'        => $school->id,
            'academic_year_id' => $year->id,
            'level'            => '2P',
            'section'          => 'B',
        ]);

        $this->actingAs($director, 'api')
            ->postJson('/v1/classes', [
                'academic_year_id' => $year->id,
                'level'            => '2P',
                'section'          => 'B',
                'name'             => '2ème Primaire B',
            ])
            ->assertStatus(500); // unique constraint violation
    }

    // ── Assign Students ───────────────────────────────────────────────────────

    public function test_director_can_assign_students(): void
    {
        [$school, $director, $year] = $this->makeSchoolWithYear();
        $class    = SchoolClass::factory()->create(['school_id' => $school->id, 'academic_year_id' => $year->id, 'max_capacity' => 30]);
        $students = Student::factory()->count(3)->create(['school_id' => $school->id]);

        $this->actingAs($director, 'api')
            ->postJson("/v1/classes/{$class->id}/students", [
                'student_ids' => $students->pluck('id')->toArray(),
            ])
            ->assertOk()
            ->assertJsonPath('data.students_count', 3);
    }

    public function test_student_moves_to_new_class_same_year(): void
    {
        [$school, $director, $year] = $this->makeSchoolWithYear();
        $classA  = SchoolClass::factory()->create(['school_id' => $school->id, 'academic_year_id' => $year->id, 'section' => 'A', 'max_capacity' => 30]);
        $classB  = SchoolClass::factory()->create(['school_id' => $school->id, 'academic_year_id' => $year->id, 'section' => 'B', 'max_capacity' => 30]);
        $student = Student::factory()->create(['school_id' => $school->id]);

        // Assign to A
        $this->actingAs($director, 'api')
            ->postJson("/v1/classes/{$classA->id}/students", ['student_ids' => [$student->id]])
            ->assertOk();

        // Move to B — should remove from A automatically
        $this->actingAs($director, 'api')
            ->postJson("/v1/classes/{$classB->id}/students", ['student_ids' => [$student->id]])
            ->assertOk();

        $this->assertDatabaseMissing('class_students', ['school_class_id' => $classA->id, 'student_id' => $student->id]);
        $this->assertDatabaseHas('class_students',    ['school_class_id' => $classB->id, 'student_id' => $student->id]);
    }

    public function test_cannot_exceed_capacity(): void
    {
        [$school, $director, $year] = $this->makeSchoolWithYear();
        $class    = SchoolClass::factory()->create(['school_id' => $school->id, 'academic_year_id' => $year->id, 'max_capacity' => 2]);
        $students = Student::factory()->count(3)->create(['school_id' => $school->id]);

        $this->actingAs($director, 'api')
            ->postJson("/v1/classes/{$class->id}/students", [
                'student_ids' => $students->pluck('id')->toArray(),
            ])
            ->assertStatus(422);
    }

    // ── Remove Student ────────────────────────────────────────────────────────

    public function test_director_can_remove_student_from_class(): void
    {
        [$school, $director, $year] = $this->makeSchoolWithYear();
        $class   = SchoolClass::factory()->create(['school_id' => $school->id, 'academic_year_id' => $year->id, 'max_capacity' => 30]);
        $student = Student::factory()->create(['school_id' => $school->id]);

        $this->actingAs($director, 'api')
            ->postJson("/v1/classes/{$class->id}/students", ['student_ids' => [$student->id]]);

        $this->actingAs($director, 'api')
            ->deleteJson("/v1/classes/{$class->id}/students/{$student->id}")
            ->assertOk();

        $this->assertDatabaseMissing('class_students', ['school_class_id' => $class->id, 'student_id' => $student->id]);
    }

    // ── Delete Class ──────────────────────────────────────────────────────────

    public function test_cannot_delete_class_with_students(): void
    {
        [$school, $director, $year] = $this->makeSchoolWithYear();
        $class   = SchoolClass::factory()->create(['school_id' => $school->id, 'academic_year_id' => $year->id, 'max_capacity' => 30]);
        $student = Student::factory()->create(['school_id' => $school->id]);

        $this->actingAs($director, 'api')
            ->postJson("/v1/classes/{$class->id}/students", ['student_ids' => [$student->id]]);

        $this->actingAs($director, 'api')
            ->deleteJson("/v1/classes/{$class->id}")
            ->assertStatus(422);
    }

    // ── Tenancy ───────────────────────────────────────────────────────────────

    public function test_tenancy_isolates_classes_between_schools(): void
    {
        [$school, $director, $year] = $this->makeSchoolWithYear();

        $otherSchool = School::factory()->create();
        $otherYear   = AcademicYear::factory()->create(['school_id' => $otherSchool->id]);
        SchoolClass::factory()->count(5)->create(['school_id' => $otherSchool->id, 'academic_year_id' => $otherYear->id]);

        SchoolClass::factory()->count(2)->create(['school_id' => $school->id, 'academic_year_id' => $year->id]);

        $this->actingAs($director, 'api')
            ->getJson('/v1/classes')
            ->assertOk()
            ->assertJsonPath('data.total', 2);
    }

    // ── Unassigned Students ───────────────────────────────────────────────────

    public function test_unassigned_students_returns_only_unaffected(): void
    {
        [$school, $director, $year] = $this->makeSchoolWithYear();
        $class    = SchoolClass::factory()->create(['school_id' => $school->id, 'academic_year_id' => $year->id, 'max_capacity' => 30]);
        $assigned = Student::factory()->create(['school_id' => $school->id]);
        Student::factory()->count(2)->create(['school_id' => $school->id]);

        $this->actingAs($director, 'api')
            ->postJson("/v1/classes/{$class->id}/students", ['student_ids' => [$assigned->id]]);

        $this->actingAs($director, 'api')
            ->getJson("/v1/students/unassigned?academic_year_id={$year->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }
}
