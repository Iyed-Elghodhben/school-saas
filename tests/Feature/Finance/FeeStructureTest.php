<?php

namespace Tests\Feature\Finance;

use App\Models\User;
use App\Modules\Enrollment\Models\AcademicYear;
use App\Modules\Finance\Models\FeeStructure;
use App\Modules\School\Models\School;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeeStructureTest extends TestCase
{
    use RefreshDatabase;

    private function makeSchoolWithDirectorAndYear(): array
    {
        $school       = School::factory()->create();
        $director     = User::factory()->director()->create(['school_id' => $school->id]);
        $academicYear = AcademicYear::factory()->create(['school_id' => $school->id]);
        return [$school, $director, $academicYear];
    }

    // ── List ─────────────────────────────────────────────────────────────────

    public function test_director_can_list_fee_structures(): void
    {
        [$school, $director, $year] = $this->makeSchoolWithDirectorAndYear();
        FeeStructure::factory()->count(3)->create([
            'school_id'        => $school->id,
            'academic_year_id' => $year->id,
        ]);

        $this->actingAs($director, 'api')
            ->getJson('/v1/fee-structures')
            ->assertOk()
            ->assertJsonPath('data.total', 3);
    }

    public function test_unauthenticated_cannot_list_fee_structures(): void
    {
        $this->getJson('/v1/fee-structures')->assertUnauthorized();
    }

    public function test_tenancy_isolates_fee_structures_between_schools(): void
    {
        [$school, $director, $year] = $this->makeSchoolWithDirectorAndYear();
        FeeStructure::factory()->count(2)->create([
            'school_id'        => $school->id,
            'academic_year_id' => $year->id,
        ]);

        $otherSchool = School::factory()->create();
        $otherYear   = AcademicYear::factory()->create(['school_id' => $otherSchool->id]);
        FeeStructure::factory()->count(5)->create([
            'school_id'        => $otherSchool->id,
            'academic_year_id' => $otherYear->id,
        ]);

        $this->actingAs($director, 'api')
            ->getJson('/v1/fee-structures')
            ->assertOk()
            ->assertJsonPath('data.total', 2);
    }

    // ── Create ────────────────────────────────────────────────────────────────

    public function test_director_can_create_fee_structure(): void
    {
        [$school, $director, $year] = $this->makeSchoolWithDirectorAndYear();

        $this->actingAs($director, 'api')
            ->postJson('/v1/fee-structures', [
                'academic_year_id' => $year->id,
                'name'             => 'Frais de scolarité',
                'amount'           => 400.000,
                'frequency'        => 'monthly',
                'due_day'          => 5,
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Frais de scolarité')
            ->assertJsonPath('data.frequency', 'monthly');

        $this->assertDatabaseHas('fee_structures', [
            'school_id' => $school->id,
            'name'      => 'Frais de scolarité',
        ]);
    }

    public function test_teacher_cannot_create_fee_structure(): void
    {
        [$school, $director, $year] = $this->makeSchoolWithDirectorAndYear();
        $teacher = User::factory()->teacher()->create(['school_id' => $school->id]);

        $this->actingAs($teacher, 'api')
            ->postJson('/v1/fee-structures', [
                'academic_year_id' => $year->id,
                'name'             => 'Test',
                'amount'           => 100,
                'frequency'        => 'monthly',
            ])
            ->assertForbidden();
    }

    public function test_create_fee_structure_validation_fails_without_required_fields(): void
    {
        [$school, $director, $year] = $this->makeSchoolWithDirectorAndYear();

        $this->actingAs($director, 'api')
            ->postJson('/v1/fee-structures', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['academic_year_id', 'name', 'amount', 'frequency']);
    }

    // ── Show ─────────────────────────────────────────────────────────────────

    public function test_director_can_show_fee_structure(): void
    {
        [$school, $director, $year] = $this->makeSchoolWithDirectorAndYear();
        $fs = FeeStructure::factory()->create([
            'school_id'        => $school->id,
            'academic_year_id' => $year->id,
            'name'             => 'Inscription',
        ]);

        $this->actingAs($director, 'api')
            ->getJson("/v1/fee-structures/{$fs->id}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Inscription');
    }

    // ── Update ────────────────────────────────────────────────────────────────

    public function test_director_can_update_fee_structure(): void
    {
        [$school, $director, $year] = $this->makeSchoolWithDirectorAndYear();
        $fs = FeeStructure::factory()->create([
            'school_id'        => $school->id,
            'academic_year_id' => $year->id,
        ]);

        $this->actingAs($director, 'api')
            ->putJson("/v1/fee-structures/{$fs->id}", ['amount' => 500, 'is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);
    }

    // ── Delete ────────────────────────────────────────────────────────────────

    public function test_director_can_delete_fee_structure(): void
    {
        [$school, $director, $year] = $this->makeSchoolWithDirectorAndYear();
        $fs = FeeStructure::factory()->create([
            'school_id'        => $school->id,
            'academic_year_id' => $year->id,
        ]);

        $this->actingAs($director, 'api')
            ->deleteJson("/v1/fee-structures/{$fs->id}")
            ->assertOk()
            ->assertJsonPath('data', null);

        $this->assertSoftDeleted('fee_structures', ['id' => $fs->id]);
    }
}
