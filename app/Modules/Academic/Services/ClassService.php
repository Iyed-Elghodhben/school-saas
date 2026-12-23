<?php

namespace App\Modules\Academic\Services;

use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Enrollment\Models\Student;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class ClassService
{
    public function listClasses(array $filters = []): LengthAwarePaginator
    {
        $query = SchoolClass::with('academicYear')
                            ->withCount('students');

        if (!empty($filters['academic_year_id'])) {
            $query->where('academic_year_id', $filters['academic_year_id']);
        }

        if (!empty($filters['level'])) {
            $query->where('level', $filters['level']);
        }

        return $query->orderByRaw("CASE level
                WHEN '1P' THEN 1 WHEN '2P' THEN 2 WHEN '3P' THEN 3
                WHEN '4P' THEN 4 WHEN '5P' THEN 5 WHEN '6P' THEN 6
                WHEN '7'  THEN 7 WHEN '8'  THEN 8 WHEN '9'  THEN 9
                WHEN '1S' THEN 10 WHEN '2S' THEN 11 WHEN '3S' THEN 12
                WHEN '4S' THEN 13 ELSE 99 END")
                     ->orderBy('section')
                     ->paginate(25);
    }

    public function createClass(array $data): SchoolClass
    {
        $class = SchoolClass::create(array_merge($data, [
            'school_id' => app('current_school_id'),
        ]));

        return $class->load('academicYear')->loadCount('students');
    }

    public function findClass(int $id): SchoolClass
    {
        return SchoolClass::with('academicYear')->withCount('students')->findOrFail($id);
    }

    public function updateClass(SchoolClass $class, array $data): SchoolClass
    {
        $class->update($data);
        return $class->fresh(['academicYear'])->loadCount('students');
    }

    public function deleteClass(SchoolClass $class): void
    {
        if ($class->students()->count() > 0) {
            throw ValidationException::withMessages([
                'class' => [__('academic.class_has_students')],
            ]);
        }

        $class->delete();
    }

    public function getStudentsInClass(SchoolClass $class): Collection
    {
        return $class->students()->orderBy('last_name')->orderBy('first_name')->get();
    }

    public function assignStudents(SchoolClass $class, array $studentIds): SchoolClass
    {
        $schoolId    = app('current_school_id');
        $academicYearId = $class->academic_year_id;

        // Vérifier que tous les élèves appartiennent à cette école
        $validIds = Student::whereIn('id', $studentIds)
                           ->where('school_id', $schoolId)
                           ->pluck('id')
                           ->toArray();

        if (count($validIds) !== count($studentIds)) {
            throw ValidationException::withMessages([
                'student_ids' => [__('academic.invalid_students')],
            ]);
        }

        // Vérifier capacité
        $currentCount = $class->students()->count();
        $newTotal     = $currentCount + count(array_diff($studentIds, $class->students()->pluck('students.id')->toArray()));

        if ($newTotal > $class->max_capacity) {
            throw ValidationException::withMessages([
                'student_ids' => [__('academic.class_capacity_exceeded')],
            ]);
        }

        // Sync: upsert avec academic_year_id (retire les anciennes affectations dans d'autres classes pour cette année)
        foreach ($validIds as $studentId) {
            // Retirer l'élève de toute autre classe de la même année académique
            \DB::table('class_students')
               ->where('student_id', $studentId)
               ->where('academic_year_id', $academicYearId)
               ->where('school_class_id', '!=', $class->id)
               ->delete();

            // Insérer dans la nouvelle classe si pas déjà là
            \DB::table('class_students')->upsert(
                [
                    'school_class_id'  => $class->id,
                    'student_id'       => $studentId,
                    'academic_year_id' => $academicYearId,
                    'assigned_at'      => now(),
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ],
                ['student_id', 'academic_year_id'],
                ['school_class_id', 'assigned_at', 'updated_at']
            );
        }

        return $class->fresh(['academicYear'])->loadCount('students');
    }

    public function removeStudent(SchoolClass $class, int $studentId): void
    {
        $class->students()->detach($studentId);
    }

    public function getUnassignedStudents(int $academicYearId): Collection
    {
        $assignedIds = \DB::table('class_students')
                          ->where('academic_year_id', $academicYearId)
                          ->pluck('student_id');

        return Student::whereNotIn('id', $assignedIds)
                      ->orderBy('last_name')
                      ->orderBy('first_name')
                      ->get();
    }
}
