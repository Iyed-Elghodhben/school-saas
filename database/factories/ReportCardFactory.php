<?php

namespace Database\Factories;

use App\Modules\Grades\Models\ReportCard;
use Illuminate\Database\Eloquent\Factories\Factory;

class ReportCardFactory extends Factory
{
    protected $model = ReportCard::class;

    public function definition(): array
    {
        return [
            'school_id'        => null,
            'academic_year_id' => null,
            'student_id'       => null,
            'trimester'        => 1,
            'grade_data'       => ['subjects' => [], 'general_average' => null, 'mention' => null],
            'generated_at'     => now(),
            'published_at'     => null,
        ];
    }

    public function published(): static
    {
        return $this->state(['published_at' => now()]);
    }
}
