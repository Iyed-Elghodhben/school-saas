<?php

namespace Database\Factories;

use App\Modules\Enrollment\Models\AcademicYear;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcademicYear>
 */
class AcademicYearFactory extends Factory
{
    protected $model = AcademicYear::class;

    public function definition(): array
    {
        $start = fake()->unique()->numberBetween(2018, 2035);
        return [
            'school_id'  => null,
            'name'       => "{$start}-" . ($start + 1),
            'start_date' => "{$start}-09-01",
            'end_date'   => ($start + 1) . '-06-30',
            'is_current' => false,
        ];
    }

    public function current(): static
    {
        return $this->state(['is_current' => true]);
    }
}
