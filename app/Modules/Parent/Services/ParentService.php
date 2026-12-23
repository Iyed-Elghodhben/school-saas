<?php

namespace App\Modules\Parent\Services;

use App\Models\User;
use App\Modules\Attendance\Models\Attendance;
use App\Modules\Enrollment\Models\Student;
use App\Modules\Finance\Models\Payment;
use App\Modules\Grades\Models\Exam;
use App\Modules\Grades\Models\ReportCard;
use App\Modules\Grades\Services\GradesService;
use App\Modules\Academic\Models\TimetableSlot;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ParentService
{
    public function __construct(private readonly GradesService $gradesService) {}

    // ── Parent ↔ Student linking (director actions) ───────────────────────────

    public function listStudentParents(Student $student): Collection
    {
        return $student->parentUsers()->get();
    }

    public function linkParent(Student $student, int $parentUserId, string $relationship): void
    {
        $parent = User::where('school_id', app('current_school_id'))
                      ->where('id', $parentUserId)
                      ->where('role', 'parent')
                      ->firstOrFail();

        $exists = DB::table('student_parents')
            ->where('student_id', $student->id)
            ->where('parent_user_id', $parentUserId)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'parent_user_id' => __('Parent::parent.already_linked'),
            ]);
        }

        DB::table('student_parents')->insert([
            'school_id'      => app('current_school_id'),
            'student_id'     => $student->id,
            'parent_user_id' => $parent->id,
            'relationship'   => $relationship,
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);
    }

    public function unlinkParent(Student $student, int $parentUserId): void
    {
        DB::table('student_parents')
            ->where('student_id', $student->id)
            ->where('parent_user_id', $parentUserId)
            ->delete();
    }

    // ── Parent portal (read-only) ─────────────────────────────────────────────

    /**
     * List all children linked to this parent (school-scoped).
     */
    public function myChildren(User $parent): Collection
    {
        return $parent->linkedStudents()
            ->where('students.school_id', app('current_school_id'))
            ->with(['enrollments.academicYear'])
            ->get();
    }

    /**
     * Resolve a child and verify the requesting parent is linked to them.
     */
    public function resolveChild(User $parent, int $studentId): Student
    {
        $student = $parent->linkedStudents()
            ->where('students.school_id', app('current_school_id'))
            ->where('students.id', $studentId)
            ->first();

        if (!$student) {
            abort(403, __('Parent::parent.not_your_child'));
        }

        return $student;
    }

    public function childGrades(Student $student, int $academicYearId): array
    {
        return $this->gradesService->studentGrades($student->id, $academicYearId);
    }

    public function childAttendance(Student $student, array $filters = []): Collection
    {
        $query = Attendance::with('timetableSlot.subject', 'timetableSlot.schoolClass')
            ->where('student_id', $student->id);

        if (!empty($filters['from'])) {
            $query->whereDate('date', '>=', $filters['from']);
        }
        if (!empty($filters['to'])) {
            $query->whereDate('date', '<=', $filters['to']);
        }

        return $query->orderBy('date', 'desc')->get();
    }

    public function childTimetable(Student $student, int $academicYearId): Collection
    {
        // Find which class the student is in for this year
        $classId = DB::table('class_students')
            ->where('student_id', $student->id)
            ->where('academic_year_id', $academicYearId)
            ->value('school_class_id');

        if (!$classId) {
            return collect();
        }

        return TimetableSlot::with(['subject', 'teacher:id,name', 'room'])
            ->where('academic_year_id', $academicYearId)
            ->where('school_class_id', $classId)
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();
    }

    public function childPayments(Student $student): Collection
    {
        return Payment::with('feeStructure')
            ->where('student_id', $student->id)
            ->orderBy('due_date', 'desc')
            ->get();
    }

    public function childReportCards(Student $student, ?int $academicYearId = null): Collection
    {
        $query = ReportCard::where('student_id', $student->id)
            ->whereNotNull('published_at'); // only published bulletins visible to parents

        if ($academicYearId) {
            $query->where('academic_year_id', $academicYearId);
        }

        return $query->orderBy('academic_year_id')->orderBy('trimester')->get();
    }
}
