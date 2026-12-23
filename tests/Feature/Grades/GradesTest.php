<?php

namespace Tests\Feature\Grades;

use App\Models\User;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Enrollment\Models\AcademicYear;
use App\Modules\Enrollment\Models\Student;
use App\Modules\Grades\Models\Exam;
use App\Modules\Grades\Models\ExamType;
use App\Modules\Grades\Models\Grade;
use App\Modules\Grades\Models\ReportCard;
use App\Modules\School\Models\School;
use App\Modules\School\Models\Subject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GradesTest extends TestCase
{
    use RefreshDatabase;

    private function makeContext(): array
    {
        $school    = School::factory()->create();
        $director  = User::factory()->director()->create(['school_id' => $school->id]);
        $teacher   = User::factory()->teacher()->create(['school_id' => $school->id]);
        $year      = AcademicYear::factory()->create(['school_id' => $school->id]);
        $class     = SchoolClass::factory()->create(['school_id' => $school->id, 'academic_year_id' => $year->id]);
        $subject   = Subject::factory()->create(['school_id' => $school->id]);
        $examType  = ExamType::factory()->create(['school_id' => $school->id, 'name' => 'Devoir']);
        $students  = Student::factory()->count(3)->create(['school_id' => $school->id]);

        return compact('school', 'director', 'teacher', 'year', 'class', 'subject', 'examType', 'students');
    }

    private function makeExam(array $ctx, array $override = []): Exam
    {
        return Exam::factory()->create(array_merge([
            'school_id'        => $ctx['school']->id,
            'academic_year_id' => $ctx['year']->id,
            'school_class_id'  => $ctx['class']->id,
            'subject_id'       => $ctx['subject']->id,
            'exam_type_id'     => $ctx['examType']->id,
            'teacher_id'       => $ctx['teacher']->id,
            'trimester'        => 1,
            'coefficient'      => 1.0,
            'max_score'        => 20,
        ], $override));
    }

    // ── Exam Types ────────────────────────────────────────────────────────────

    public function test_director_can_list_exam_types(): void
    {
        $ctx = $this->makeContext();
        $this->actingAs($ctx['director'], 'api')
            ->getJson('/v1/exam-types')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_director_can_create_exam_type(): void
    {
        $ctx = $this->makeContext();
        $this->actingAs($ctx['director'], 'api')
            ->postJson('/v1/exam-types', ['name' => 'TP', 'max_score' => 20])
            ->assertStatus(201)
            ->assertJsonPath('data.name', 'TP');
    }

    public function test_duplicate_exam_type_name_rejected(): void
    {
        $ctx = $this->makeContext();
        $this->actingAs($ctx['director'], 'api')
            ->postJson('/v1/exam-types', ['name' => 'Devoir'])
            ->assertStatus(422);
    }

    // ── Exams ─────────────────────────────────────────────────────────────────

    public function test_director_can_create_exam(): void
    {
        $ctx = $this->makeContext();
        $this->actingAs($ctx['director'], 'api')
            ->postJson('/v1/exams', [
                'academic_year_id' => $ctx['year']->id,
                'school_class_id'  => $ctx['class']->id,
                'subject_id'       => $ctx['subject']->id,
                'exam_type_id'     => $ctx['examType']->id,
                'teacher_id'       => $ctx['teacher']->id,
                'name'             => 'Devoir 1',
                'date'             => '2026-10-01',
                'trimester'        => 1,
                'coefficient'      => 2,
                'max_score'        => 20,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.name', 'Devoir 1')
            ->assertJsonPath('data.trimester', 1);
    }

    public function test_teacher_can_list_exams(): void
    {
        $ctx = $this->makeContext();
        $this->makeExam($ctx);
        $this->makeExam($ctx, ['trimester' => 2]);

        $this->actingAs($ctx['teacher'], 'api')
            ->getJson("/v1/exams?school_class_id={$ctx['class']->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_filter_exams_by_trimester(): void
    {
        $ctx = $this->makeContext();
        $this->makeExam($ctx, ['trimester' => 1]);
        $this->makeExam($ctx, ['trimester' => 2]);
        $this->makeExam($ctx, ['trimester' => 3]);

        $this->actingAs($ctx['director'], 'api')
            ->getJson('/v1/exams?trimester=2')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    // ── Batch grades ──────────────────────────────────────────────────────────

    public function test_teacher_can_submit_batch_grades(): void
    {
        $ctx  = $this->makeContext();
        $exam = $this->makeExam($ctx);

        $payload = [
            'grades' => $ctx['students']->map(fn($s) => [
                'student_id' => $s->id,
                'score'      => 14.5,
                'comment'    => 'Bien',
            ])->toArray(),
        ];

        $this->actingAs($ctx['teacher'], 'api')
            ->postJson("/v1/exams/{$exam->id}/grades", $payload)
            ->assertOk();

        $this->assertDatabaseCount('grades', 3);
        $this->assertDatabaseHas('grades', [
            'exam_id'    => $exam->id,
            'student_id' => $ctx['students'][0]->id,
            'score'      => 14.5,
        ]);
    }

    public function test_batch_grades_upsert_on_resubmit(): void
    {
        $ctx  = $this->makeContext();
        $exam = $this->makeExam($ctx);

        $s = $ctx['students'][0];

        $this->actingAs($ctx['teacher'], 'api')
            ->postJson("/v1/exams/{$exam->id}/grades", [
                'grades' => [['student_id' => $s->id, 'score' => 10.0]],
            ])
            ->assertOk();

        $this->actingAs($ctx['teacher'], 'api')
            ->postJson("/v1/exams/{$exam->id}/grades", [
                'grades' => [['student_id' => $s->id, 'score' => 16.0]],
            ])
            ->assertOk();

        $this->assertEquals(1, Grade::where('exam_id', $exam->id)->where('student_id', $s->id)->count());
        $this->assertDatabaseHas('grades', ['exam_id' => $exam->id, 'student_id' => $s->id, 'score' => 16.0]);
    }

    public function test_score_above_max_is_accepted_at_service_level(): void
    {
        // Validation doesn't cap score at max_score on API — that's a business rule, not validation
        $ctx  = $this->makeContext();
        $exam = $this->makeExam($ctx);

        $this->actingAs($ctx['teacher'], 'api')
            ->postJson("/v1/exams/{$exam->id}/grades", [
                'grades' => [['student_id' => $ctx['students'][0]->id, 'score' => 25]],
            ])
            ->assertOk();
    }

    // ── Student grades summary ────────────────────────────────────────────────

    public function test_student_grades_returns_weighted_averages(): void
    {
        $ctx   = $this->makeContext();
        $stud  = $ctx['students'][0];

        // Exam 1: coeff 2, score 10/20 → normalized 10
        $exam1 = $this->makeExam($ctx, ['coefficient' => 2.0, 'max_score' => 20]);
        Grade::factory()->create([
            'school_id' => $ctx['school']->id, 'exam_id' => $exam1->id,
            'student_id' => $stud->id, 'score' => 10, 'graded_by' => $ctx['teacher']->id,
        ]);

        // Exam 2: coeff 1, score 20/20 → normalized 20
        $exam2 = $this->makeExam($ctx, ['coefficient' => 1.0, 'max_score' => 20]);
        Grade::factory()->create([
            'school_id' => $ctx['school']->id, 'exam_id' => $exam2->id,
            'student_id' => $stud->id, 'score' => 20, 'graded_by' => $ctx['teacher']->id,
        ]);

        // Weighted average = (10*2 + 20*1) / (2+1) = 40/3 ≈ 13.33
        $response = $this->actingAs($ctx['director'], 'api')
            ->getJson("/v1/grades/students/{$stud->id}?academic_year_id={$ctx['year']->id}")
            ->assertOk();

        $subjects = $response->json('data.1.subjects'); // trimester 1
        $this->assertNotEmpty($subjects);
        $this->assertEquals(13.33, $subjects[0]['average']);
    }

    // ── Report card generation ────────────────────────────────────────────────

    public function test_director_can_generate_report_card(): void
    {
        $ctx  = $this->makeContext();
        $stud = $ctx['students'][0];
        $exam = $this->makeExam($ctx, ['trimester' => 1]);

        Grade::factory()->create([
            'school_id' => $ctx['school']->id, 'exam_id' => $exam->id,
            'student_id' => $stud->id, 'score' => 15, 'graded_by' => $ctx['teacher']->id,
        ]);

        $this->actingAs($ctx['director'], 'api')
            ->postJson('/v1/report-cards/generate', [
                'student_id'       => $stud->id,
                'academic_year_id' => $ctx['year']->id,
                'trimester'        => 1,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.trimester', 1)
            ->assertJsonPath('data.student_id', $stud->id);

        $this->assertDatabaseHas('report_cards', [
            'student_id' => $stud->id,
            'trimester'  => 1,
        ]);
    }

    public function test_regenerate_overwrites_existing_report_card(): void
    {
        $ctx  = $this->makeContext();
        $stud = $ctx['students'][0];

        ReportCard::factory()->create([
            'school_id'        => $ctx['school']->id,
            'academic_year_id' => $ctx['year']->id,
            'student_id'       => $stud->id,
            'trimester'        => 1,
        ]);

        $this->actingAs($ctx['director'], 'api')
            ->postJson('/v1/report-cards/generate', [
                'student_id'       => $stud->id,
                'academic_year_id' => $ctx['year']->id,
                'trimester'        => 1,
            ])
            ->assertStatus(201);

        $this->assertEquals(1, ReportCard::where('student_id', $stud->id)->count());
    }

    public function test_director_can_publish_report_card(): void
    {
        $ctx  = $this->makeContext();
        $card = ReportCard::factory()->create([
            'school_id'        => $ctx['school']->id,
            'academic_year_id' => $ctx['year']->id,
            'student_id'       => $ctx['students'][0]->id,
            'trimester'        => 1,
        ]);

        $this->actingAs($ctx['director'], 'api')
            ->patchJson("/v1/report-cards/{$card->id}/publish")
            ->assertOk()
            ->assertJsonPath('data.published_at', fn($v) => $v !== null);
    }

    public function test_pdf_download_returns_pdf(): void
    {
        $ctx  = $this->makeContext();
        $card = ReportCard::factory()->create([
            'school_id'        => $ctx['school']->id,
            'academic_year_id' => $ctx['year']->id,
            'student_id'       => $ctx['students'][0]->id,
            'trimester'        => 1,
            'grade_data'       => ['subjects' => [], 'general_average' => null, 'mention' => null],
        ]);

        $this->actingAs($ctx['director'], 'api')
            ->getJson("/v1/report-cards/{$card->id}/pdf")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_send_email_skips_when_no_parent_email(): void
    {
        Mail::fake();
        $ctx  = $this->makeContext();
        $card = ReportCard::factory()->create([
            'school_id'        => $ctx['school']->id,
            'academic_year_id' => $ctx['year']->id,
            'student_id'       => $ctx['students'][0]->id,
            'trimester'        => 1,
        ]);

        // student has no parent_email → no mail sent, endpoint still returns 200
        $this->actingAs($ctx['director'], 'api')
            ->postJson("/v1/report-cards/{$card->id}/send-email")
            ->assertOk();

        Mail::assertNothingSent();
    }

    // ── Tenancy ───────────────────────────────────────────────────────────────

    public function test_exams_are_tenant_isolated(): void
    {
        $ctx         = $this->makeContext();
        $otherSchool = School::factory()->create();
        $otherYear   = AcademicYear::factory()->create(['school_id' => $otherSchool->id]);
        $otherClass  = SchoolClass::factory()->create(['school_id' => $otherSchool->id, 'academic_year_id' => $otherYear->id]);
        $otherTeacher= User::factory()->teacher()->create(['school_id' => $otherSchool->id]);
        $otherSubj   = Subject::factory()->create(['school_id' => $otherSchool->id]);
        $otherType   = ExamType::factory()->create(['school_id' => $otherSchool->id, 'name' => 'Other']);

        Exam::factory()->count(3)->create([
            'school_id' => $otherSchool->id, 'academic_year_id' => $otherYear->id,
            'school_class_id' => $otherClass->id, 'subject_id' => $otherSubj->id,
            'exam_type_id' => $otherType->id, 'teacher_id' => $otherTeacher->id,
        ]);

        $this->makeExam($ctx);

        $this->actingAs($ctx['director'], 'api')
            ->getJson('/v1/exams')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }
}
