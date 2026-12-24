<?php

namespace Tests\Feature\Platform;

use App\Models\User;
use App\Modules\Platform\Services\SubscriptionService;
use App\Modules\School\Models\School;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformAdminTest extends TestCase
{
    use RefreshDatabase;

    private function superAdmin(): User
    {
        return User::factory()->superAdmin()->create();
    }

    public function test_super_admin_can_list_schools_across_tenants(): void
    {
        School::factory()->count(3)->create();

        $this->actingAs($this->superAdmin(), 'api')
            ->getJson('/v1/admin/schools')
            ->assertOk()
            ->assertJsonPath('data.total', 3);
    }

    public function test_super_admin_can_onboard_a_school_with_director(): void
    {
        $this->actingAs($this->superAdmin(), 'api')
            ->postJson('/v1/admin/schools', [
                'name'              => 'École El Amel',
                'plan'              => 'growth',
                'director_name'     => 'Salah Director',
                'director_email'    => 'salah@amel.tn',
                'director_password' => 'password123',
            ])
            ->assertCreated()
            ->assertJsonPath('data.school.status', 'trial')
            ->assertJsonPath('data.school.plan', 'growth')
            ->assertJsonPath('data.director.role', 'director');

        $this->assertDatabaseHas('users', ['email' => 'salah@amel.tn', 'role' => 'director']);
        $this->assertDatabaseHas('schools', ['name' => 'École El Amel', 'status' => 'trial']);
    }

    public function test_director_cannot_access_platform_admin(): void
    {
        $school   = School::factory()->create();
        $director = User::factory()->director()->create(['school_id' => $school->id]);

        $this->actingAs($director, 'api')
            ->getJson('/v1/admin/schools')
            ->assertForbidden();
    }

    public function test_suspending_a_school_blocks_its_tenant_requests(): void
    {
        $school   = School::factory()->create(['status' => 'active']);
        $director = User::factory()->director()->create(['school_id' => $school->id]);

        // Works while active.
        $this->actingAs($director, 'api')->getJson('/v1/students')->assertOk();

        // Super-admin suspends it.
        $this->actingAs($this->superAdmin(), 'api')
            ->patchJson("/v1/admin/schools/{$school->id}/suspend")
            ->assertOk();

        // Tenant request now blocked.
        $this->actingAs($director->fresh(), 'api')
            ->getJson('/v1/students')
            ->assertForbidden()
            ->assertJsonPath('status.message', 'school_suspended');
    }

    public function test_expire_trials_flips_elapsed_trials_to_inactive(): void
    {
        $expired = School::factory()->create(['status' => 'trial', 'trial_ends_at' => now()->subDay()]);
        $valid   = School::factory()->create(['status' => 'trial', 'trial_ends_at' => now()->addDays(10)]);

        $count = app(SubscriptionService::class)->expireTrials();

        $this->assertSame(1, $count);
        $this->assertSame('inactive', $expired->fresh()->status);
        $this->assertSame('trial', $valid->fresh()->status);
    }

    public function test_metrics_reports_mrr_from_active_schools(): void
    {
        School::factory()->create(['status' => 'active', 'plan' => 'starter']); // 180
        School::factory()->create(['status' => 'active', 'plan' => 'scale']);   // 580
        School::factory()->create(['status' => 'trial',  'plan' => 'growth']);  // not billed

        $this->actingAs($this->superAdmin(), 'api')
            ->getJson('/v1/admin/metrics')
            ->assertOk()
            ->assertJsonPath('data.mrr', 760)
            ->assertJsonPath('data.active_schools', 2);
    }

    public function test_expire_trials_is_scheduled_daily(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('platform:expire-trials')
            ->assertSuccessful();
    }
}
