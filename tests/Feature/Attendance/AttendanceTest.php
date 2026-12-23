<?php

namespace Tests\Feature\Attendance;

use App\Models\User;
use App\Modules\Academic\Models\Room;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Academic\Models\TimetableSlot;
use App\Modules\Attendance\Models\Attendance;
use App\Modules\Enrollment\Models\AcademicYear;
use App\Modules\Enrollment\Models\Student;
use App\Modules\School\Models\School;
use App\Modules\School\Models\Subject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    private function makeContext(): array
    {
        $school   = School::factory()->create();
        $director = User::factory()->director()->create(['school_id' => $school->id]);
        $teacher  = User::factory()->teacher()->create(['school_id' => $school->id]);
        $year     = AcademicYear::factory()->create(['school_id' => $school->id]);
        $class    = SchoolClass::factory()->create(['school_id' => $school->id, 'academic_year_id' => $year->id]);
        $subject  = Subject::factory()->create(['school_id' => $school->id]);
        $slot     = TimetableSlot::factory()->create([
            'school_id'        => $school->id,
            'academic_year_id' => $year->id,
            'school_class_id'  => $class->id,
            'subject_id'       => $subject->id,
            'teacher_id'       => $teacher->id,
            'day_of_week'      => 1,
            'start_time'       => '08:00:00',
            'end_time'         => '10:00:00',
        ]);
        $students = Student::factory()->count(3)->create(['school_id' => $school->id]);

        return compact('school', 'director', 'teacher', 'year', 'class', 'subject', 'slot', 'students');
    }

    private function rollCallPayload(array $ctx, string $status = 'present'): array
    {
        return [
            'date'    => '2026-09-15',
            'records' => $ctx['students']->map(fn($s) => [
                'student_id' => $s->id,
                'status'     => $status,
            ])->toArray(),
        ];
    }

    // ── Roll call ─────────────────────────────────────────────────────────────

    public function test_teacher_can_submit_roll_call(): void
    {
        $ctx = $this->makeContext();

        $this->actingAs($ctx['teacher'], 'api')
            ->postJson("/v1/attendance/slots/{$ctx['slot']->id}/roll-call", $this->rollCallPayload($ctx))
            ->assertOk();

        $this->assertDatabaseCount('attendances', 3);
        $this->assertDatabaseHas('attendances', [
            'timetable_slot_id' => $ctx['slot']->id,
            'student_id'        => $ctx['students'][0]->id,
            'date'              => '2026-09-15',
            'status'            => 'present',
        ]);
    }

    public function test_roll_call_upserts_on_resubmit(): void
    {
        $ctx = $this->makeContext();

        // First submit: all present
        $this->actingAs($ctx['teacher'], 'api')
            ->postJson("/v1/attendance/slots/{$ctx['slot']->id}/roll-call", $this->rollCallPayload($ctx, 'present'))
            ->assertOk();

        // Second submit: first student absent
        $payload = $this->rollCallPayload($ctx, 'present');
        $payload['records'][0]['status'] = 'absent';

        $this->actingAs($ctx['teacher'], 'api')
            ->postJson("/v1/attendance/slots/{$ctx['slot']->id}/roll-call", $payload)
            ->assertOk();

        $this->assertDatabaseCount('attendances', 3); // no duplicates
        $this->assertDatabaseHas('attendances', [
            'student_id' => $ctx['students'][0]->id,
            'status'     => 'absent',
        ]);
    }

    public function test_invalid_status_rejected(): void
    {
        $ctx = $this->makeContext();

        $this->actingAs($ctx['teacher'], 'api')
            ->postJson("/v1/attendance/slots/{$ctx['slot']->id}/roll-call", [
                'date'    => '2026-09-15',
                'records' => [['student_id' => $ctx['students'][0]->id, 'status' => 'MISSING']],
            ])
            ->assertStatus(422);
    }

    // ── Student attendance view ───────────────────────────────────────────────

    public function test_teacher_can_view_student_attendance(): void
    {
        $ctx = $this->makeContext();

        Attendance::factory()->count(5)->create([
            'school_id'         => $ctx['school']->id,
            'timetable_slot_id' => $ctx['slot']->id,
            'student_id'        => $ctx['students'][0]->id,
        ]);

        $this->actingAs($ctx['teacher'], 'api')
            ->getJson("/v1/attendance/students/{$ctx['students'][0]->id}")
            ->assertOk()
            ->assertJsonCount(5, 'data');
    }

    public function test_student_attendance_filtered_by_date_range(): void
    {
        $ctx = $this->makeContext();

        Attendance::factory()->create([
            'school_id'         => $ctx['school']->id,
            'timetable_slot_id' => $ctx['slot']->id,
            'student_id'        => $ctx['students'][0]->id,
            'date'              => '2026-09-01',
        ]);
        Attendance::factory()->create([
            'school_id'         => $ctx['school']->id,
            'timetable_slot_id' => $ctx['slot']->id,
            'student_id'        => $ctx['students'][0]->id,
            'date'              => '2026-09-20',
        ]);

        $this->actingAs($ctx['teacher'], 'api')
            ->getJson("/v1/attendance/students/{$ctx['students'][0]->id}?from=2026-09-10&to=2026-09-30")
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    // ── Slot attendance view ──────────────────────────────────────────────────

    public function test_teacher_can_view_slot_attendance(): void
    {
        $ctx = $this->makeContext();

        foreach ($ctx['students'] as $student) {
            Attendance::factory()->create([
                'school_id'         => $ctx['school']->id,
                'timetable_slot_id' => $ctx['slot']->id,
                'student_id'        => $student->id,
                'date'              => '2026-09-15',
            ]);
        }

        $this->actingAs($ctx['teacher'], 'api')
            ->getJson("/v1/attendance/slots/{$ctx['slot']->id}?date=2026-09-15")
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }

    // ── Justify ───────────────────────────────────────────────────────────────

    public function test_director_can_justify_absence(): void
    {
        $ctx = $this->makeContext();

        $attendance = Attendance::factory()->absent()->create([
            'school_id'         => $ctx['school']->id,
            'timetable_slot_id' => $ctx['slot']->id,
            'student_id'        => $ctx['students'][0]->id,
        ]);

        $this->actingAs($ctx['director'], 'api')
            ->patchJson("/v1/attendance/{$attendance->id}/justify", [
                'reason' => 'Certificat médical',
            ])
            ->assertOk()
            ->assertJsonPath('data.justified', true)
            ->assertJsonPath('data.reason', 'Certificat médical');
    }

    public function test_teacher_cannot_justify(): void
    {
        $ctx = $this->makeContext();

        $attendance = Attendance::factory()->absent()->create([
            'school_id'         => $ctx['school']->id,
            'timetable_slot_id' => $ctx['slot']->id,
            'student_id'        => $ctx['students'][0]->id,
        ]);

        $this->actingAs($ctx['teacher'], 'api')
            ->patchJson("/v1/attendance/{$attendance->id}/justify", ['reason' => 'Test'])
            ->assertStatus(403);
    }

    // ── Reports ───────────────────────────────────────────────────────────────

    public function test_report_returns_aggregated_stats(): void
    {
        $ctx = $this->makeContext();

        // 2 absences, 1 present for student[0]
        Attendance::factory()->absent()->create([
            'school_id' => $ctx['school']->id,
            'timetable_slot_id' => $ctx['slot']->id,
            'student_id' => $ctx['students'][0]->id,
            'date' => '2026-09-10',
        ]);
        Attendance::factory()->absent()->create([
            'school_id' => $ctx['school']->id,
            'timetable_slot_id' => $ctx['slot']->id,
            'student_id' => $ctx['students'][0]->id,
            'date' => '2026-09-11',
        ]);
        Attendance::factory()->create([
            'school_id' => $ctx['school']->id,
            'timetable_slot_id' => $ctx['slot']->id,
            'student_id' => $ctx['students'][0]->id,
            'date' => '2026-09-12',
            'status' => 'present',
        ]);

        $response = $this->actingAs($ctx['director'], 'api')
            ->getJson('/v1/attendance/reports')
            ->assertOk();

        $student = collect($response->json('data'))
            ->firstWhere('student_id', $ctx['students'][0]->id);

        $this->assertEquals(3, $student['total']);
        $this->assertEquals(2, $student['absent_count']);
        $this->assertEquals(1, $student['present_count']);
    }

    public function test_at_risk_filters_by_threshold(): void
    {
        $ctx = $this->makeContext();

        // 3 absences out of 3 → 100% = at risk
        foreach (['2026-09-10', '2026-09-11', '2026-09-12'] as $date) {
            Attendance::factory()->absent()->create([
                'school_id'         => $ctx['school']->id,
                'timetable_slot_id' => $ctx['slot']->id,
                'student_id'        => $ctx['students'][0]->id,
                'date'              => $date,
            ]);
        }
        // 0 absences — not at risk
        Attendance::factory()->create([
            'school_id'         => $ctx['school']->id,
            'timetable_slot_id' => $ctx['slot']->id,
            'student_id'        => $ctx['students'][1]->id,
            'date'              => '2026-09-10',
            'status'            => 'present',
        ]);

        $this->actingAs($ctx['director'], 'api')
            ->getJson('/v1/attendance/at-risk?threshold=20')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    // ── Tenancy ───────────────────────────────────────────────────────────────

    public function test_attendance_tenant_isolation(): void
    {
        $ctx         = $this->makeContext();
        $otherSchool = School::factory()->create();
        $otherYear   = AcademicYear::factory()->create(['school_id' => $otherSchool->id]);
        $otherClass  = SchoolClass::factory()->create(['school_id' => $otherSchool->id, 'academic_year_id' => $otherYear->id]);
        $otherTeacher = User::factory()->teacher()->create(['school_id' => $otherSchool->id]);
        $otherSubject = Subject::factory()->create(['school_id' => $otherSchool->id]);
        $otherStudent = Student::factory()->create(['school_id' => $otherSchool->id]);
        $otherSlot   = TimetableSlot::factory()->create([
            'school_id'        => $otherSchool->id,
            'academic_year_id' => $otherYear->id,
            'school_class_id'  => $otherClass->id,
            'subject_id'       => $otherSubject->id,
            'teacher_id'       => $otherTeacher->id,
        ]);

        // Create attendance for other school (different dates to avoid unique constraint)
        foreach (['2026-09-10', '2026-09-11', '2026-09-12'] as $date) {
            Attendance::factory()->create([
                'school_id'         => $otherSchool->id,
                'timetable_slot_id' => $otherSlot->id,
                'student_id'        => $otherStudent->id,
                'date'              => $date,
            ]);
        }
        // Create for our school
        Attendance::factory()->create([
            'school_id'         => $ctx['school']->id,
            'timetable_slot_id' => $ctx['slot']->id,
            'student_id'        => $ctx['students'][0]->id,
        ]);

        $this->actingAs($ctx['director'], 'api')
            ->getJson('/v1/attendance/reports')
            ->assertOk()
            ->assertJsonCount(1, 'data'); // only our school's student
    }
}
