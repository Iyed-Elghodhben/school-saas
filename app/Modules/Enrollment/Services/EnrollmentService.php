<?php

namespace App\Modules\Enrollment\Services;

use App\Modules\Enrollment\Models\AcademicYear;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Enrollment\Models\Student;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class EnrollmentService
{
    // ── Academic Years ────────────────────────────────────────────────────────

    public function listAcademicYears(): LengthAwarePaginator
    {
        return AcademicYear::orderByDesc('start_date')->paginate(20);
    }

    public function createAcademicYear(array $data): AcademicYear
    {
        $schoolId = app('current_school_id');

        if (!empty($data['is_current'])) {
            AcademicYear::where('school_id', $schoolId)->update(['is_current' => false]);
        }

        return AcademicYear::create(array_merge($data, ['school_id' => $schoolId]));
    }

    public function setCurrentAcademicYear(int $id): AcademicYear
    {
        $schoolId = app('current_school_id');
        AcademicYear::where('school_id', $schoolId)->update(['is_current' => false]);
        $year = AcademicYear::findOrFail($id);
        $year->update(['is_current' => true]);
        return $year->fresh();
    }

    // ── Students ──────────────────────────────────────────────────────────────

    public function listStudents(array $filters = []): LengthAwarePaginator
    {
        $query = Student::query();

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('first_name_ar', 'like', "%{$search}%")
                  ->orWhere('last_name_ar', 'like', "%{$search}%")
                  ->orWhere('parent_phone', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['gender'])) {
            $query->where('gender', $filters['gender']);
        }

        return $query->orderBy('last_name')->orderBy('first_name')->paginate(25);
    }

    public function createStudent(array $data): Student
    {
        return Student::create(array_merge($data, [
            'school_id' => app('current_school_id'),
        ]));
    }

    public function findStudent(int $id): Student
    {
        return Student::findOrFail($id);
    }

    public function updateStudent(Student $student, array $data): Student
    {
        $student->update($data);
        return $student->fresh();
    }

    public function deleteStudent(Student $student): void
    {
        $student->delete();
    }

    // ── Enrollments ───────────────────────────────────────────────────────────

    public function listEnrollments(array $filters = []): LengthAwarePaginator
    {
        $query = Enrollment::with(['student', 'academicYear']);

        if (!empty($filters['academic_year_id'])) {
            $query->where('academic_year_id', $filters['academic_year_id']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->orderByDesc('enrollment_date')->paginate(25);
    }

    public function enroll(array $data): Enrollment
    {
        $schoolId = app('current_school_id');

        $alreadyEnrolled = Enrollment::where('student_id', $data['student_id'])
            ->where('academic_year_id', $data['academic_year_id'])
            ->exists();

        if ($alreadyEnrolled) {
            throw new \RuntimeException('student_already_enrolled');
        }

        return Enrollment::create(array_merge($data, [
            'school_id'       => $schoolId,
            'enrollment_date' => $data['enrollment_date'] ?? now()->toDateString(),
        ]));
    }

    public function updateEnrollmentStatus(Enrollment $enrollment, string $status): Enrollment
    {
        $enrollment->update(['status' => $status]);
        return $enrollment->fresh(['student', 'academicYear']);
    }
}
