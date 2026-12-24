<?php

namespace Tests\Feature\Communication;

use App\Models\User;
use App\Modules\Communication\Models\Announcement;
use App\Modules\School\Models\School;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnnouncementTest extends TestCase
{
    use RefreshDatabase;

    private function makeContext(): array
    {
        $school    = School::factory()->create();
        $director  = User::factory()->director()->create(['school_id' => $school->id]);
        $secretary = User::factory()->secretary()->create(['school_id' => $school->id]);
        $teacher   = User::factory()->teacher()->create(['school_id' => $school->id]);

        return compact('school', 'director', 'secretary', 'teacher');
    }

    public function test_director_publishes_announcement_to_role_and_recipients_are_notified(): void
    {
        $ctx = $this->makeContext();
        // Two teachers in the school → both should receive it.
        $t2 = User::factory()->teacher()->create(['school_id' => $ctx['school']->id]);

        $this->actingAs($ctx['director'], 'api')
            ->postJson('/v1/announcements', [
                'title'         => 'Réunion pédagogique',
                'body'          => 'Jeudi à 14h en salle des profs.',
                'audience_type' => 'role',
                'audience_ref'  => 'teacher',
            ])
            ->assertCreated()
            ->assertJsonPath('data.title', 'Réunion pédagogique')
            ->assertJsonPath('data.author_id', $ctx['director']->id);

        $announcement = Announcement::withoutGlobalScopes()->first();

        // Recipient rows + in-app notifications for both teachers.
        foreach ([$ctx['teacher']->id, $t2->id] as $uid) {
            $this->assertDatabaseHas('announcement_recipients', [
                'announcement_id' => $announcement->id,
                'user_id'         => $uid,
            ]);
            $this->assertDatabaseHas('app_notifications', [
                'school_id' => $ctx['school']->id,
                'user_id'   => $uid,
                'type'      => 'announcement',
            ]);
        }
    }

    public function test_teacher_cannot_publish_announcement(): void
    {
        $ctx = $this->makeContext();

        $this->actingAs($ctx['teacher'], 'api')
            ->postJson('/v1/announcements', [
                'title'         => 'X',
                'body'          => 'Y',
                'audience_type' => 'all',
            ])
            ->assertForbidden();
    }

    public function test_audience_ref_is_required_unless_audience_is_all(): void
    {
        $ctx = $this->makeContext();

        $this->actingAs($ctx['director'], 'api')
            ->postJson('/v1/announcements', [
                'title'         => 'X',
                'body'          => 'Y',
                'audience_type' => 'role',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('audience_ref');
    }

    public function test_addressed_user_can_mark_announcement_read(): void
    {
        $ctx = $this->makeContext();

        $this->actingAs($ctx['director'], 'api')
            ->postJson('/v1/announcements', [
                'title'         => 'Info',
                'body'          => 'Détails',
                'audience_type' => 'role',
                'audience_ref'  => 'teacher',
            ])->assertCreated();

        $announcement = Announcement::withoutGlobalScopes()->first();

        $this->actingAs($ctx['teacher'], 'api')
            ->patchJson("/v1/announcements/{$announcement->id}/read")
            ->assertOk();

        $this->assertDatabaseMissing('announcement_recipients', [
            'announcement_id' => $announcement->id,
            'user_id'         => $ctx['teacher']->id,
            'read_at'         => null,
        ]);
    }

    public function test_announcements_list_is_scoped_to_school(): void
    {
        $ctx = $this->makeContext();
        $other = $this->makeContext();

        $this->actingAs($ctx['director'], 'api')
            ->postJson('/v1/announcements', [
                'title' => 'Mine', 'body' => 'b', 'audience_type' => 'all',
            ])->assertCreated();

        $this->actingAs($other['director'], 'api')
            ->getJson('/v1/announcements')
            ->assertOk()
            ->assertJsonPath('data.total', 0);
    }
}
