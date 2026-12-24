<?php

namespace Tests\Feature\Communication;

use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Communication\Services\AudienceResolver;
use App\Modules\Communication\Services\NotificationService;
use App\Modules\Enrollment\Models\AcademicYear;
use App\Modules\Enrollment\Models\Student;
use App\Modules\School\Models\School;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();
        // Bind the tenant the way SchoolTenantMiddleware would during a request.
        app()->instance('current_school_id', $this->school->id);

        config()->set('communication.whatsapp.enabled', true);
        config()->set('communication.whatsapp.driver', 'log');
    }

    // ── AudienceResolver ────────────────────────────────────────────────────────

    public function test_resolves_role_audience_within_school(): void
    {
        $teacherA = User::factory()->teacher()->create(['school_id' => $this->school->id]);
        $teacherB = User::factory()->teacher()->create(['school_id' => $this->school->id]);
        User::factory()->director()->create(['school_id' => $this->school->id]);

        // Another school's teacher must never appear.
        $other = School::factory()->create();
        User::factory()->teacher()->create(['school_id' => $other->id]);

        $users = app(AudienceResolver::class)->resolve('role', 'teacher');

        $this->assertEqualsCanonicalizing(
            [$teacherA->id, $teacherB->id],
            $users->pluck('id')->all(),
        );
    }

    public function test_resolves_parents_of_class(): void
    {
        $year  = AcademicYear::factory()->create(['school_id' => $this->school->id]);
        $class = SchoolClass::factory()->create([
            'school_id'        => $this->school->id,
            'academic_year_id' => $year->id,
        ]);

        $student = Student::factory()->create(['school_id' => $this->school->id]);
        $class->students()->attach($student->id, [
            'academic_year_id' => $year->id,
            'assigned_at'      => now(),
        ]);

        $parent = User::factory()->create(['school_id' => $this->school->id, 'role' => 'parent']);
        $parent->linkedStudents()->attach($student->id, [
            'school_id'    => $this->school->id,
            'relationship' => 'parent',
        ]);

        // A parent with no child in the class must be excluded.
        User::factory()->create(['school_id' => $this->school->id, 'role' => 'parent']);

        $users = app(AudienceResolver::class)->resolve('parents_of_class', (string) $class->id);

        $this->assertEquals([$parent->id], $users->pluck('id')->all());
    }

    public function test_resolves_explicit_user_ids_rescoped_to_school(): void
    {
        $a = User::factory()->teacher()->create(['school_id' => $this->school->id]);
        $other = School::factory()->create();
        $foreign = User::factory()->teacher()->create(['school_id' => $other->id]);

        $users = app(AudienceResolver::class)
            ->resolve('users', "{$a->id},{$foreign->id}");

        $this->assertEquals([$a->id], $users->pluck('id')->all());
    }

    // ── NotificationService ──────────────────────────────────────────────────────

    public function test_notify_persists_in_app_notification(): void
    {
        $user = User::factory()->teacher()->create(['school_id' => $this->school->id]);

        app(NotificationService::class)->notify($user, 'announcement', [
            'title' => 'Réunion',
            'body'  => 'Demain à 9h',
            'data'  => ['foo' => 'bar'],
        ]);

        $this->assertDatabaseHas('app_notifications', [
            'school_id' => $this->school->id,
            'user_id'   => $user->id,
            'type'      => 'announcement',
            'title'     => 'Réunion',
        ]);
    }

    public function test_unread_count_and_mark_all_read(): void
    {
        $user    = User::factory()->teacher()->create(['school_id' => $this->school->id]);
        $service = app(NotificationService::class);

        $service->notify($user, 'absence', ['title' => 'Absence', 'body' => null]);
        $service->notify($user, 'absence', ['title' => 'Absence', 'body' => null]);

        $this->assertSame(2, $service->unreadCount($user));

        $service->markAllRead($user);

        $this->assertSame(0, $service->unreadCount($user));
    }

    // ── HTTP endpoints ───────────────────────────────────────────────────────────

    public function test_user_lists_own_notifications_and_unread_count(): void
    {
        $user = User::factory()->teacher()->create(['school_id' => $this->school->id]);
        app(NotificationService::class)->notify($user, 'announcement', ['title' => 'Hi', 'body' => null]);

        $this->actingAs($user, 'api')
            ->getJson('/v1/notifications')
            ->assertOk()
            ->assertJsonPath('data.total', 1);

        $this->actingAs($user, 'api')
            ->getJson('/v1/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('data.unread', 1);
    }

    public function test_user_marks_all_notifications_read_via_endpoint(): void
    {
        $user = User::factory()->teacher()->create(['school_id' => $this->school->id]);
        $svc  = app(NotificationService::class);
        $svc->notify($user, 'announcement', ['title' => 'A', 'body' => null]);
        $svc->notify($user, 'announcement', ['title' => 'B', 'body' => null]);

        $this->actingAs($user, 'api')
            ->patchJson('/v1/notifications/read-all')
            ->assertOk();

        $this->assertSame(0, $svc->unreadCount($user->fresh()));
    }
}
