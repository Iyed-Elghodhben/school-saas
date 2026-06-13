<?php

namespace Database\Factories;

use App\Modules\Enrollment\Models\AcademicYear;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Enrollment\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enrollment>
 */
class EnrollmentFactory extends Factory
{
    protected $model = Enrollment::class;

    public function definition(): array
    {
        return [
            'school_id'       => null,
            'student_id'      => null,
            'academic_year_id' => null,
            'status'          => 'pending',
            'enrollment_date' => now()->toDateString(),
        ];
    }

    public function active(): static
    {
        return $this->state(['status' => 'active']);
    }
}
