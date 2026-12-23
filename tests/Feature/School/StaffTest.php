<?php

namespace Tests\Feature\School;

use App\Models\User;
use App\Modules\School\Models\StaffLeave;
use App\Modules\School\Models\Subject;
use App\Modules\School\Models\School;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class StaffTest extends TestCase
{
    use RefreshDatabase;

    private function makeSchoolWithDirector(): array
    {
        $school   = School::factory()->create();
        $director = User::factory()->director()->create(['school_id' => $school->id]);
        return [$school, $director];
    }

    // ── Subjects ──────────────────────────────────────────────────────────────

    public function test_director_can_list_subjects(): void
    {
        [$school, $director] = $this->makeSchoolWithDirector();
        Subject::factory()->count(3)->create(['school_id' => $school->id]);

        $this->actingAs($director, 'api')
            ->getJson('/v1/subjects')
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_director_can_create_subject(): void
    {
        [$school, $director] = $this->makeSchoolWithDirector();

        $this->actingAs($director, 'api')
            ->postJson('/v1/subjects', ['name' => 'Mathématiques', 'code' => 'MATH'])
            ->assertStatus(201)
            ->assertJsonPath('data.name', 'Mathématiques');

        $this->assertDatabaseHas('subjects', ['school_id' => $school->id, 'code' => 'MATH']);
    }

    public function test_subject_tenancy(): void
    {
        [$school, $director] = $this->makeSchoolWithDirector();
        $other = School::factory()->create();
        Subject::factory()->count(5)->create(['school_id' => $other->id]);
        Subject::factory()->count(2)->create(['school_id' => $school->id]);

        $this->actingAs($director, 'api')
            ->getJson('/v1/subjects')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    // ── Staff CRUD ────────────────────────────────────────────────────────────

    public function test_director_can_create_teacher_with_profile_and_subjects(): void
    {
        [$school, $director] = $this->makeSchoolWithDirector();
        $subject = Subject::factory()->create(['school_id' => $school->id]);

        $this->actingAs($director, 'api')
            ->postJson('/v1/staff', [
                'name'        => 'Ahmed Ben Ali',
                'email'       => 'ahmed@test.tn',
                'role'        => 'teacher',
                'password'    => 'password123',
                'subject_ids' => [$subject->id],
                'profile'     => [
                    'contract_type' => 'permanent',
                    'weekly_hours'  => 18,
                    'hire_date'     => '2023-09-01',
                ],
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.role', 'teacher')
            ->assertJsonPath('data.staff_profile.contract_type', 'permanent')
            ->assertJsonCount(1, 'data.subjects');
    }

    public function test_can_create_cashier(): void
    {
        [$school, $director] = $this->makeSchoolWithDirector();

        $this->actingAs($director, 'api')
            ->postJson('/v1/staff', [
                'name'     => 'Caissier Test',
                'email'    => 'caissier@test.tn',
                'role'     => 'cashier',
                'password' => 'password123',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.role', 'cashier');
    }

    public function test_director_role_rejected_for_staff_creation(): void
    {
        [, $director] = $this->makeSchoolWithDirector();

        $this->actingAs($director, 'api')
            ->postJson('/v1/staff', [
                'name'     => 'Bad',
                'email'    => 'bad@test.tn',
                'role'     => 'director',
                'password' => 'password123',
            ])
            ->assertStatus(422);
    }

    public function test_director_can_update_staff_profile(): void
    {
        [$school, $director] = $this->makeSchoolWithDirector();
        $teacher = User::factory()->teacher()->create(['school_id' => $school->id]);

        $this->actingAs($director, 'api')
            ->putJson("/v1/staff/{$teacher->id}", [
                'profile' => ['contract_type' => 'temporary', 'weekly_hours' => 12],
            ])
            ->assertOk()
            ->assertJsonPath('data.staff_profile.contract_type', 'temporary');
    }

    public function test_filter_staff_by_role(): void
    {
        [$school, $director] = $this->makeSchoolWithDirector();
        User::factory()->teacher()->count(3)->create(['school_id' => $school->id]);
        User::factory()->create(['school_id' => $school->id, 'role' => 'cashier']);

        $this->actingAs($director, 'api')
            ->getJson('/v1/staff?role=teacher')
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_staff_tenancy(): void
    {
        [$school, $director] = $this->makeSchoolWithDirector();
        $other = School::factory()->create();
        User::factory()->teacher()->count(5)->create(['school_id' => $other->id]);
        User::factory()->teacher()->count(2)->create(['school_id' => $school->id]);

        $this->actingAs($director, 'api')
            ->getJson('/v1/staff')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    // ── Leaves ────────────────────────────────────────────────────────────────

    public function test_director_can_create_leave_for_staff(): void
    {
        [$school, $director] = $this->makeSchoolWithDirector();
        $teacher = User::factory()->teacher()->create(['school_id' => $school->id]);

        $this->actingAs($director, 'api')
            ->postJson("/v1/staff/{$teacher->id}/leaves", [
                'type'       => 'annual',
                'start_date' => '2026-07-01',
                'end_date'   => '2026-07-10',
                'reason'     => 'Vacances annuelles',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.type', 'annual')
            ->assertJsonPath('data.status', 'pending');
    }

    public function test_director_can_approve_leave(): void
    {
        [$school, $director] = $this->makeSchoolWithDirector();
        $teacher = User::factory()->teacher()->create(['school_id' => $school->id]);
        $leave   = StaffLeave::factory()->create([
            'user_id'   => $teacher->id,
            'school_id' => $school->id,
        ]);

        $this->actingAs($director, 'api')
            ->patchJson("/v1/staff/{$teacher->id}/leaves/{$leave->id}/review", [
                'status' => 'approved',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');
    }

    public function test_cannot_delete_approved_leave(): void
    {
        [$school, $director] = $this->makeSchoolWithDirector();
        $teacher = User::factory()->teacher()->create(['school_id' => $school->id]);
        $leave   = StaffLeave::factory()->approved()->create([
            'user_id'   => $teacher->id,
            'school_id' => $school->id,
        ]);

        $this->actingAs($director, 'api')
            ->deleteJson("/v1/staff/{$teacher->id}/leaves/{$leave->id}")
            ->assertStatus(422);
    }

    public function test_director_can_delete_pending_leave(): void
    {
        [$school, $director] = $this->makeSchoolWithDirector();
        $teacher = User::factory()->teacher()->create(['school_id' => $school->id]);
        $leave   = StaffLeave::factory()->create([
            'user_id'   => $teacher->id,
            'school_id' => $school->id,
        ]);

        $this->actingAs($director, 'api')
            ->deleteJson("/v1/staff/{$teacher->id}/leaves/{$leave->id}")
            ->assertOk();

        $this->assertSoftDeleted('staff_leaves', ['id' => $leave->id]);
    }
}
