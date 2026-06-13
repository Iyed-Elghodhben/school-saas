<?php

namespace Database\Factories;

use App\Modules\Enrollment\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    protected $model = Student::class;

    public function definition(): array
    {
        return [
            'school_id'    => null,
            'first_name'   => fake()->firstName(),
            'last_name'    => fake()->lastName(),
            'gender'       => fake()->randomElement(['male', 'female']),
            'date_of_birth' => fake()->dateTimeBetween('-18 years', '-5 years')->format('Y-m-d'),
            'parent_name'  => fake()->name(),
            'parent_phone' => '+216' . fake()->numerify('########'),
            'parent_email' => fake()->safeEmail(),
        ];
    }
}
