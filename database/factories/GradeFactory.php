<?php

namespace Database\Factories;

use App\Modules\Grades\Models\Grade;
use Illuminate\Database\Eloquent\Factories\Factory;

class GradeFactory extends Factory
{
    protected $model = Grade::class;

    public function definition(): array
    {
        return [
            'school_id'  => null,
            'exam_id'    => null,
            'student_id' => null,
            'score'      => fake()->randomFloat(2, 0, 20),
            'comment'    => null,
            'graded_by'  => null,
        ];
    }
}
