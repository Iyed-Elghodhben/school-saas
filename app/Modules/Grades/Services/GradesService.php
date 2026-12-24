<?php

namespace App\Modules\Grades\Services;

use App\Modules\Grades\Events\ReportCardPublished;
use App\Modules\Grades\Models\Exam;
use App\Modules\Grades\Models\ExamType;
use App\Modules\Grades\Models\Grade;
use App\Modules\Grades\Models\ReportCard;
use App\Modules\School\Models\School;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as BaseCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Maatwebsite\Excel\Facades\Excel;

class GradesService
{
    // ── Exam Types ────────────────────────────────────────────────────────────

    public function listExamTypes(): Collection
    {
        return ExamType::orderBy('name')->get();
    }

    public function createExamType(array $data): ExamType
    {
        return ExamType::create(array_merge($data, ['school_id' => app('current_school_id')]));
    }

    public function updateExamType(ExamType $type, array $data): ExamType
    {
        $type->update($data);
        return $type->fresh();
    }

    public function deleteExamType(ExamType $type): void
    {
        $type->delete();
    }

    // ── Exams ─────────────────────────────────────────────────────────────────

    public function listExams(array $filters = []): Collection
    {
        $query = Exam::with(['examType', 'subject', 'teacher:id,name', 'schoolClass']);

        foreach (['school_class_id', 'subject_id', 'trimester', 'academic_year_id'] as $key) {
            if (!empty($filters[$key])) {
                $query->where($key, $filters[$key]);
            }
        }

        return $query->orderBy('date')->get();
    }

    public function createExam(array $data): Exam
    {
        return Exam::create(array_merge($data, ['school_id' => app('current_school_id')]));
    }

    public function findExam(int $id): Exam
    {
        return Exam::with(['examType', 'subject', 'teacher:id,name', 'schoolClass'])->findOrFail($id);
    }

    public function updateExam(Exam $exam, array $data): Exam
    {
        $exam->update($data);
        return $exam->fresh(['examType', 'subject', 'teacher', 'schoolClass']);
    }

    public function deleteExam(Exam $exam): void
    {
        $exam->delete();
    }

    // ── Grades ────────────────────────────────────────────────────────────────

    /**
     * Batch upsert grades for an exam.
     * $grades = [['student_id' => x, 'score' => 14.5, 'comment' => '...'], ...]
     */
    public function batchGrade(Exam $exam, array $grades, int $teacherId): void
    {
        $schoolId = app('current_school_id');
        $now      = now();

        $rows = array_map(fn($g) => [
            'school_id'  => $schoolId,
            'exam_id'    => $exam->id,
            'student_id' => $g['student_id'],
            'score'      => $g['score'],
            'comment'    => $g['comment'] ?? null,
            'graded_by'  => $teacherId,
            'created_at' => $now,
            'updated_at' => $now,
        ], $grades);

        DB::table('grades')->upsert(
            $rows,
            ['exam_id', 'student_id'],
            ['score', 'comment', 'graded_by', 'updated_at']
        );
    }

    /**
     * Get all grades for a student in a given year, grouped by trimester → subject.
     */
    public function studentGrades(int $studentId, int $academicYearId): array
    {
        $exams = Exam::with(['subject', 'grades' => fn($q) => $q->where('student_id', $studentId)])
            ->where('academic_year_id', $academicYearId)
            ->get();

        return $this->buildGradeData($studentId, $exams);
    }

    /**
     * Import grades from an uploaded Excel file.
     * Expected columns: student_id, score, comment (optional)
     */
    public function importGrades(Exam $exam, $file, int $teacherId): array
    {
        $rows    = Excel::toArray([], $file)[0] ?? [];
        $header  = array_map('strtolower', array_shift($rows) ?? []);
        $grades  = [];
        $errors  = [];

        foreach ($rows as $i => $row) {
            $data = array_combine($header, $row);
            $sid  = (int) ($data['student_id'] ?? 0);
            $score= (float) ($data['score'] ?? -1);

            if (!$sid) {
                $errors[] = "Ligne " . ($i + 2) . " : student_id manquant";
                continue;
            }
            if ($score < 0 || $score > $exam->max_score) {
                $errors[] = "Ligne " . ($i + 2) . " : note invalide ({$score})";
                continue;
            }
            $grades[] = ['student_id' => $sid, 'score' => $score, 'comment' => $data['comment'] ?? null];
        }

        if (!empty($grades)) {
            $this->batchGrade($exam, $grades, $teacherId);
        }

        return ['imported' => count($grades), 'errors' => $errors];
    }

    // ── Report Cards ──────────────────────────────────────────────────────────

    /**
     * Generate (or regenerate) a report card for a student/trimester.
     * Stores a JSON snapshot of grades + averages.
     */
    public function generateReportCard(int $studentId, int $academicYearId, int $trimester): ReportCard
    {
        $exams = Exam::with(['subject', 'grades' => fn($q) => $q->where('student_id', $studentId)])
            ->where('academic_year_id', $academicYearId)
            ->where('trimester', $trimester)
            ->get();

        $gradeData = $this->buildGradeData($studentId, $exams)[$trimester] ?? [];

        return ReportCard::updateOrCreate(
            [
                'school_id'        => app('current_school_id'),
                'academic_year_id' => $academicYearId,
                'student_id'       => $studentId,
                'trimester'        => $trimester,
            ],
            [
                'grade_data'   => $gradeData,
                'generated_at' => now(),
                'published_at' => null,
            ]
        );
    }

    /**
     * Publish a report card (makes it visible to parents/students).
     */
    public function publishReportCard(ReportCard $card): ReportCard
    {
        $card->update(['published_at' => now()]);
        ReportCardPublished::dispatch($card);
        return $card->fresh();
    }

    /**
     * Export a report card as PDF bytes.
     */
    public function exportReportCardPdf(ReportCard $card): string
    {
        $card->load('student', 'academicYear');
        $school = School::withoutGlobalScopes()->find(app('current_school_id'));

        $html = view('Grades::pdf.report_card', [
            'card'     => $card,
            'school'   => $school,
            'trimester'=> $card->trimester,
        ])->render();

        $pdf = app('dompdf.wrapper');
        $pdf->loadHTML($html)->setPaper('a4', 'portrait');

        return $pdf->output();
    }

    /**
     * Send a report card by email to the student's parents.
     * Requires the student to have a parent_email field.
     */
    public function sendReportCardByEmail(ReportCard $card): void
    {
        $card->load('student', 'academicYear');
        $email = $card->student->parent_email ?? null;

        if (!$email) {
            return;
        }

        $pdf     = $this->exportReportCardPdf($card);
        $subject = "Bulletin — T{$card->trimester} {$card->academicYear->name}";

        Mail::raw('Veuillez trouver en pièce jointe le bulletin de votre enfant.', function ($m) use ($email, $subject, $pdf, $card) {
            $m->to($email)
              ->subject($subject)
              ->attachData($pdf, "bulletin_t{$card->trimester}.pdf", ['mime' => 'application/pdf']);
        });
    }

    // ── Averages (core calculation) ───────────────────────────────────────────

    /**
     * Build structured grade data grouped by trimester.
     * Returns: [trimester => ['subjects' => [...], 'general_average' => x]]
     */
    private function buildGradeData(int $studentId, Collection $exams): array
    {
        $result = [];

        // Group exams by trimester → subject
        foreach ($exams->groupBy('trimester') as $trimester => $trimExams) {
            $subjectAverages = [];

            foreach ($trimExams->groupBy('subject_id') as $subjectId => $subjectExams) {
                $subjectName = $subjectExams->first()->subject->name ?? "Matière #{$subjectId}";
                $totalWeight = 0;
                $weightedSum = 0;
                $rows        = [];

                foreach ($subjectExams as $exam) {
                    $grade = $exam->grades->first();
                    if ($grade === null) {
                        continue;
                    }

                    $normalized   = $exam->max_score > 0
                        ? round(($grade->score / $exam->max_score) * 20, 2)
                        : $grade->score;

                    $weightedSum += $normalized * $exam->coefficient;
                    $totalWeight += $exam->coefficient;

                    $rows[] = [
                        'exam_id'     => $exam->id,
                        'exam_name'   => $exam->name,
                        'exam_type'   => $exam->examType->name ?? '',
                        'score'       => $grade->score,
                        'max_score'   => $exam->max_score,
                        'coefficient' => $exam->coefficient,
                        'normalized'  => $normalized,
                        'comment'     => $grade->comment,
                    ];
                }

                if ($totalWeight > 0) {
                    $subjectAvg = round($weightedSum / $totalWeight, 2);
                    $subjectAverages[] = [
                        'subject_id'  => $subjectId,
                        'subject'     => $subjectName,
                        'average'     => $subjectAvg,
                        'grades'      => $rows,
                    ];
                }
            }

            // General average = unweighted mean of subject averages
            $generalAvg = count($subjectAverages) > 0
                ? round(collect($subjectAverages)->avg('average'), 2)
                : null;

            $mention = match (true) {
                $generalAvg === null        => null,
                $generalAvg >= 18           => 'Très bien',
                $generalAvg >= 15           => 'Bien',
                $generalAvg >= 12           => 'Assez bien',
                $generalAvg >= 10           => 'Passable',
                default                     => 'Insuffisant',
            };

            $result[(int)$trimester] = [
                'trimester'       => (int) $trimester,
                'subjects'        => $subjectAverages,
                'general_average' => $generalAvg,
                'mention'         => $mention,
            ];
        }

        ksort($result);
        return $result;
    }
}
