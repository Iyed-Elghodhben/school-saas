<?php

namespace Tests\Feature\Academic;

use App\Models\User;
use App\Modules\Academic\Models\Room;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\TimetableSlot;
use App\Modules\Enrollment\Models\AcademicYear;
use App\Modules\School\Models\School;
use App\Modules\School\Models\Subject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimetableTest extends TestCase
{
    use RefreshDatabase;

    private function makeContext(): array
    {
        $school    = School::factory()->create();
        $director  = User::factory()->director()->create(['school_id' => $school->id]);
        $year      = AcademicYear::factory()->create(['school_id' => $school->id]);
        $class     = SchoolClass::factory()->create(['school_id' => $school->id, 'academic_year_id' => $year->id]);
        $teacher   = User::factory()->teacher()->create(['school_id' => $school->id]);
        $subject   = Subject::factory()->create(['school_id' => $school->id]);
        $room      = Room::factory()->create(['school_id' => $school->id]);

        return compact('school', 'director', 'year', 'class', 'teacher', 'subject', 'room');
    }

    private function slotPayload(array $ctx, array $override = []): array
    {
        return array_merge([
            'academic_year_id' => $ctx['year']->id,
            'school_class_id'  => $ctx['class']->id,
            'subject_id'       => $ctx['subject']->id,
            'teacher_id'       => $ctx['teacher']->id,
            'room_id'          => $ctx['room']->id,
            'day_of_week'      => 1,
            'start_time'       => '08:00',
            'end_time'         => '10:00',
        ], $override);
    }

    // ── Rooms ─────────────────────────────────────────────────────────────────

    public function test_director_can_list_rooms(): void
    {
        $ctx = $this->makeContext();
        Room::factory()->count(2)->create(['school_id' => $ctx['school']->id]);

        $this->actingAs($ctx['director'], 'api')
            ->getJson('/v1/rooms')
            ->assertOk()
            ->assertJsonCount(3, 'data'); // 1 from makeContext + 2 new
    }

    public function test_director_can_create_room(): void
    {
        $ctx = $this->makeContext();

        $this->actingAs($ctx['director'], 'api')
            ->postJson('/v1/rooms', [
                'name'     => 'Salle Informatique',
                'type'     => 'lab',
                'capacity' => 20,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.name', 'Salle Informatique')
            ->assertJsonPath('data.type', 'lab');
    }

    public function test_director_can_update_room(): void
    {
        $ctx  = $this->makeContext();
        $room = $ctx['room'];

        $this->actingAs($ctx['director'], 'api')
            ->putJson("/v1/rooms/{$room->id}", ['is_available' => false])
            ->assertOk()
            ->assertJsonPath('data.is_available', false);
    }

    public function test_director_can_delete_room(): void
    {
        $ctx = $this->makeContext();

        $this->actingAs($ctx['director'], 'api')
            ->deleteJson("/v1/rooms/{$ctx['room']->id}")
            ->assertOk();

        $this->assertSoftDeleted('rooms', ['id' => $ctx['room']->id]);
    }

    public function test_rooms_are_tenant_isolated(): void
    {
        $ctx         = $this->makeContext();
        $otherSchool = School::factory()->create();
        Room::factory()->count(3)->create(['school_id' => $otherSchool->id]);

        $this->actingAs($ctx['director'], 'api')
            ->getJson('/v1/rooms')
            ->assertOk()
            ->assertJsonCount(1, 'data'); // only ctx room
    }

    // ── Timetable slots ───────────────────────────────────────────────────────

    public function test_director_can_create_slot(): void
    {
        $ctx = $this->makeContext();

        $this->actingAs($ctx['director'], 'api')
            ->postJson('/v1/timetable', $this->slotPayload($ctx))
            ->assertStatus(201)
            ->assertJsonPath('data.day_of_week', 1)
            ->assertJsonPath('data.school_class_id', $ctx['class']->id);
    }

    public function test_director_can_list_slots(): void
    {
        $ctx = $this->makeContext();
        TimetableSlot::factory()->count(3)->create([
            'school_id'        => $ctx['school']->id,
            'academic_year_id' => $ctx['year']->id,
            'school_class_id'  => $ctx['class']->id,
            'subject_id'       => $ctx['subject']->id,
            'teacher_id'       => $ctx['teacher']->id,
        ]);

        $this->actingAs($ctx['director'], 'api')
            ->getJson('/v1/timetable')
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_teacher_conflict_is_detected(): void
    {
        $ctx = $this->makeContext();

        // First slot — should succeed
        $this->actingAs($ctx['director'], 'api')
            ->postJson('/v1/timetable', $this->slotPayload($ctx, ['day_of_week' => 2]))
            ->assertStatus(201);

        // Second slot — same teacher, same day, overlapping time
        $secondClass = SchoolClass::factory()->create([
            'school_id'        => $ctx['school']->id,
            'academic_year_id' => $ctx['year']->id,
        ]);

        $this->actingAs($ctx['director'], 'api')
            ->postJson('/v1/timetable', $this->slotPayload($ctx, [
                'school_class_id' => $secondClass->id,
                'day_of_week'     => 2,
                'start_time'      => '09:00',
                'end_time'        => '11:00',
            ]))
            ->assertStatus(422)
            ->assertJsonPath('errors.conflicts.0.type', 'teacher');
    }

    public function test_room_conflict_is_detected(): void
    {
        $ctx = $this->makeContext();

        $this->actingAs($ctx['director'], 'api')
            ->postJson('/v1/timetable', $this->slotPayload($ctx, ['day_of_week' => 3]))
            ->assertStatus(201);

        $secondClass   = SchoolClass::factory()->create(['school_id' => $ctx['school']->id, 'academic_year_id' => $ctx['year']->id]);
        $secondTeacher = User::factory()->teacher()->create(['school_id' => $ctx['school']->id]);

        $this->actingAs($ctx['director'], 'api')
            ->postJson('/v1/timetable', $this->slotPayload($ctx, [
                'school_class_id' => $secondClass->id,
                'teacher_id'      => $secondTeacher->id,
                'day_of_week'     => 3,
                'start_time'      => '09:00',
                'end_time'        => '11:00',
            ]))
            ->assertStatus(422)
            ->assertJsonPath('errors.conflicts.0.type', 'room');
    }

    public function test_class_conflict_is_detected(): void
    {
        $ctx = $this->makeContext();

        $this->actingAs($ctx['director'], 'api')
            ->postJson('/v1/timetable', $this->slotPayload($ctx, ['day_of_week' => 4]))
            ->assertStatus(201);

        $secondTeacher  = User::factory()->teacher()->create(['school_id' => $ctx['school']->id]);
        $secondSubject  = Subject::factory()->create(['school_id' => $ctx['school']->id]);
        $secondRoom     = Room::factory()->create(['school_id' => $ctx['school']->id]);

        $this->actingAs($ctx['director'], 'api')
            ->postJson('/v1/timetable', $this->slotPayload($ctx, [
                'teacher_id'  => $secondTeacher->id,
                'subject_id'  => $secondSubject->id,
                'room_id'     => $secondRoom->id,
                'day_of_week' => 4,
                'start_time'  => '09:00',
                'end_time'    => '11:00',
            ]))
            ->assertStatus(422)
            ->assertJsonPath('errors.conflicts.0.type', 'class');
    }

    public function test_no_conflict_adjacent_time_slots(): void
    {
        $ctx = $this->makeContext();

        // 08:00–10:00
        $this->actingAs($ctx['director'], 'api')
            ->postJson('/v1/timetable', $this->slotPayload($ctx, ['day_of_week' => 5]))
            ->assertStatus(201);

        // 10:00–12:00 — adjacent, no overlap (end == start)
        $secondClass   = SchoolClass::factory()->create(['school_id' => $ctx['school']->id, 'academic_year_id' => $ctx['year']->id]);
        $secondTeacher = User::factory()->teacher()->create(['school_id' => $ctx['school']->id]);
        $secondSubject = Subject::factory()->create(['school_id' => $ctx['school']->id]);
        $secondRoom    = Room::factory()->create(['school_id' => $ctx['school']->id]);

        $this->actingAs($ctx['director'], 'api')
            ->postJson('/v1/timetable', [
                'academic_year_id' => $ctx['year']->id,
                'school_class_id'  => $secondClass->id,
                'subject_id'       => $secondSubject->id,
                'teacher_id'       => $secondTeacher->id,
                'room_id'          => $secondRoom->id,
                'day_of_week'      => 5,
                'start_time'       => '10:00',
                'end_time'         => '12:00',
            ])
            ->assertStatus(201);
    }

    public function test_update_slot_excludes_self_from_conflict_check(): void
    {
        $ctx = $this->makeContext();

        $slot = TimetableSlot::factory()->create([
            'school_id'        => $ctx['school']->id,
            'academic_year_id' => $ctx['year']->id,
            'school_class_id'  => $ctx['class']->id,
            'subject_id'       => $ctx['subject']->id,
            'teacher_id'       => $ctx['teacher']->id,
            'room_id'          => $ctx['room']->id,
            'day_of_week'      => 1,
            'start_time'       => '08:00:00',
            'end_time'         => '10:00:00',
        ]);

        // Updating its own subject should not trigger conflict with itself
        $newSubject = Subject::factory()->create(['school_id' => $ctx['school']->id]);

        $this->actingAs($ctx['director'], 'api')
            ->putJson("/v1/timetable/{$slot->id}", ['subject_id' => $newSubject->id])
            ->assertOk()
            ->assertJsonPath('data.subject_id', $newSubject->id);
    }

    public function test_director_can_delete_slot(): void
    {
        $ctx  = $this->makeContext();
        $slot = TimetableSlot::factory()->create([
            'school_id'        => $ctx['school']->id,
            'academic_year_id' => $ctx['year']->id,
            'school_class_id'  => $ctx['class']->id,
            'subject_id'       => $ctx['subject']->id,
            'teacher_id'       => $ctx['teacher']->id,
        ]);

        $this->actingAs($ctx['director'], 'api')
            ->deleteJson("/v1/timetable/{$slot->id}")
            ->assertOk();

        $this->assertDatabaseMissing('timetable_slots', ['id' => $slot->id]);
    }

    public function test_conflict_check_endpoint(): void
    {
        $ctx = $this->makeContext();

        // Create a slot first
        TimetableSlot::factory()->create([
            'school_id'        => $ctx['school']->id,
            'academic_year_id' => $ctx['year']->id,
            'school_class_id'  => $ctx['class']->id,
            'subject_id'       => $ctx['subject']->id,
            'teacher_id'       => $ctx['teacher']->id,
            'day_of_week'      => 1,
            'start_time'       => '08:00:00',
            'end_time'         => '10:00:00',
        ]);

        $this->actingAs($ctx['director'], 'api')
            ->postJson('/v1/timetable/conflicts', [
                'academic_year_id' => $ctx['year']->id,
                'day_of_week'      => 1,
                'start_time'       => '09:00',
                'end_time'         => '11:00',
                'teacher_id'       => $ctx['teacher']->id,
            ])
            ->assertOk()
            ->assertJsonPath('data.has_conflict', true);
    }

    public function test_timetable_tenant_isolation(): void
    {
        $ctx         = $this->makeContext();
        $otherSchool = School::factory()->create();
        $otherYear   = AcademicYear::factory()->create(['school_id' => $otherSchool->id]);
        $otherClass  = SchoolClass::factory()->create(['school_id' => $otherSchool->id, 'academic_year_id' => $otherYear->id]);
        $otherTeacher = User::factory()->teacher()->create(['school_id' => $otherSchool->id]);
        $otherSubject = Subject::factory()->create(['school_id' => $otherSchool->id]);

        TimetableSlot::factory()->count(4)->create([
            'school_id'        => $otherSchool->id,
            'academic_year_id' => $otherYear->id,
            'school_class_id'  => $otherClass->id,
            'subject_id'       => $otherSubject->id,
            'teacher_id'       => $otherTeacher->id,
        ]);

        TimetableSlot::factory()->create([
            'school_id'        => $ctx['school']->id,
            'academic_year_id' => $ctx['year']->id,
            'school_class_id'  => $ctx['class']->id,
            'subject_id'       => $ctx['subject']->id,
            'teacher_id'       => $ctx['teacher']->id,
        ]);

        $this->actingAs($ctx['director'], 'api')
            ->getJson('/v1/timetable')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    // ── Room Bookings ─────────────────────────────────────────────────────────

    public function test_can_book_a_room(): void
    {
        $ctx = $this->makeContext();

        $this->actingAs($ctx['director'], 'api')
            ->postJson("/v1/rooms/{$ctx['room']->id}/bookings", [
                'title'      => 'Réunion parents',
                'date'       => '2026-09-15',
                'start_time' => '14:00',
                'end_time'   => '16:00',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.title', 'Réunion parents');
    }

    public function test_can_delete_booking(): void
    {
        $ctx     = $this->makeContext();
        $booking = $ctx['room']->bookings()->create([
            'school_id'  => $ctx['school']->id,
            'booked_by'  => $ctx['director']->id,
            'title'      => 'Test',
            'date'       => '2026-09-20',
            'start_time' => '10:00:00',
            'end_time'   => '11:00:00',
        ]);

        $this->actingAs($ctx['director'], 'api')
            ->deleteJson("/v1/rooms/{$ctx['room']->id}/bookings/{$booking->id}")
            ->assertOk();

        $this->assertSoftDeleted('room_bookings', ['id' => $booking->id]);
    }

    public function test_pdf_export_returns_pdf(): void
    {
        $ctx = $this->makeContext();

        TimetableSlot::factory()->create([
            'school_id'        => $ctx['school']->id,
            'academic_year_id' => $ctx['year']->id,
            'school_class_id'  => $ctx['class']->id,
            'subject_id'       => $ctx['subject']->id,
            'teacher_id'       => $ctx['teacher']->id,
            'day_of_week'      => 1,
            'start_time'       => '08:00:00',
            'end_time'         => '10:00:00',
        ]);

        $this->actingAs($ctx['director'], 'api')
            ->getJson('/v1/timetable/export/pdf')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }
}
