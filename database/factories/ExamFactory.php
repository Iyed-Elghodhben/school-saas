<?php

namespace Database\Factories;

use App\Modules\Grades\Models\Exam;
use Illuminate\Database\Eloquent\Factories\Factory;

class ExamFactory extends Factory
{
    protected $model = Exam::class;

    public function definition(): array
    {
        return [
            'school_id'        => null,
            'academic_year_id' => null,
            'school_class_id'  => null,
            'subject_id'       => null,
            'exam_type_id'     => null,
            'teacher_id'       => null,
            'name'             => 'Devoir ' . fake()->numberBetween(1, 5),
            'date'             => fake()->dateTimeBetween('-3 months', 'now')->format('Y-m-d'),
            'trimester'        => fake()->numberBetween(1, 3),
            'coefficient'      => 1.00,
            'max_score'        => 20,
        ];
    }
}
