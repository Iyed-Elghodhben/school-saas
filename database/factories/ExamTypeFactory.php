<?php

namespace Database\Factories;

use App\Modules\Grades\Models\ExamType;
use Illuminate\Database\Eloquent\Factories\Factory;

class ExamTypeFactory extends Factory
{
    protected $model = ExamType::class;

    public function definition(): array
    {
        static $counter = 0;
        $types = ['Devoir', 'Examen', 'TP', 'Projet', 'Oral'];
        return [
            'school_id'           => null,
            'name'                => $types[$counter++ % count($types)] . ' ' . $counter,
            'name_ar'             => null,
            'default_coefficient' => 1.00,
            'max_score'           => 20,
        ];
    }
}
