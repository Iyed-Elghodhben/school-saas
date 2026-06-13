<?php

namespace Tests\Feature\Enrollment;

use App\Models\User;
use App\Modules\Enrollment\Models\AcademicYear;
use App\Modules\School\Models\School;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicYearTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsDirector(): array
    {
        $school   = School::factory()->create();
        $director = User::factory()->director()->create(['school_id' => $school->id]);

        return [$school, $director];
    }

    // ── List ─────────────────────────────────────────────────────────────────

    public function test_director_can_list_academic_years(): void
    {
        [$school, $director] = $this->actingAsDirector();
        AcademicYear::factory()->count(3)->create(['school_id' => $school->id]);

        $response = $this->actingAs($director, 'api')
            ->getJson('/v1/academic-years');

        $response->assertOk()
            ->assertJsonPath('status.code', 200)
            ->assertJsonPath('data.total', 3);
    }

    public function test_unauthenticated_user_cannot_list_years(): void
    {
        $this->getJson('/v1/academic-years')->assertUnauthorized();
    }

    public function test_director_only_sees_own_school_years(): void
    {
        [$school, $director] = $this->actingAsDirector();
        AcademicYear::factory()->count(2)->create(['school_id' => $school->id]);

        $otherSchool = School::factory()->create();
        AcademicYear::factory()->count(5)->create(['school_id' => $otherSchool->id]);

        $response = $this->actingAs($director, 'api')
            ->getJson('/v1/academic-years');

        $response->assertOk()
            ->assertJsonPath('data.total', 2);
    }

    // ── Create ────────────────────────────────────────────────────────────────

    public function test_director_can_create_academic_year(): void
    {
        [$school, $director] = $this->actingAsDirector();

        $response = $this->actingAs($director, 'api')
            ->postJson('/v1/academic-years', [
                'name'       => '2025-2026',
                'start_date' => '2025-09-01',
                'end_date'   => '2026-06-30',
            ]);

        $response->assertCreated()
            ->assertJsonPath('status.code', 201)
            ->assertJsonPath('data.name', '2025-2026')
            ->assertJsonPath('data.school_id', $school->id);

        $this->assertDatabaseHas('academic_years', [
            'school_id' => $school->id,
            'name'      => '2025-2026',
        ]);
    }

    public function test_teacher_cannot_create_academic_year(): void
    {
        $school  = School::factory()->create();
        $teacher = User::factory()->teacher()->create(['school_id' => $school->id]);

        $this->actingAs($teacher, 'api')
            ->postJson('/v1/academic-years', [
                'name'       => '2025-2026',
                'start_date' => '2025-09-01',
                'end_date'   => '2026-06-30',
            ])
            ->assertForbidden();
    }

    public function test_creating_current_year_unsets_previous_current(): void
    {
        [$school, $director] = $this->actingAsDirector();
        $old = AcademicYear::factory()->current()->create(['school_id' => $school->id, 'name' => '2024-2025']);

        $this->actingAs($director, 'api')
            ->postJson('/v1/academic-years', [
                'name'       => '2026-2027',
                'start_date' => '2026-09-01',
                'end_date'   => '2027-06-30',
                'is_current' => true,
            ])
            ->assertCreated();

        $this->assertDatabaseHas('academic_years', ['id' => $old->id, 'is_current' => false]);
    }

    public function test_validation_requires_name_and_dates(): void
    {
        [, $director] = $this->actingAsDirector();

        $this->actingAs($director, 'api')
            ->postJson('/v1/academic-years', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'start_date', 'end_date']);
    }

    public function test_end_date_must_be_after_start_date(): void
    {
        [, $director] = $this->actingAsDirector();

        $this->actingAs($director, 'api')
            ->postJson('/v1/academic-years', [
                'name'       => '2025-2026',
                'start_date' => '2026-06-30',
                'end_date'   => '2025-09-01',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['end_date']);
    }
}
