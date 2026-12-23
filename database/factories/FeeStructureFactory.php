<?php

namespace Database\Factories;

use App\Modules\Finance\Models\FeeStructure;
use Illuminate\Database\Eloquent\Factories\Factory;

class FeeStructureFactory extends Factory
{
    protected $model = FeeStructure::class;

    public function definition(): array
    {
        return [
            'school_id'       => 1,
            'academic_year_id'=> 1,
            'name'            => fake()->words(3, true) . ' fees',
            'name_ar'         => null,
            'amount'          => fake()->randomFloat(3, 100, 1000),
            'frequency'       => fake()->randomElement(['monthly', 'quarterly', 'yearly', 'one_time']),
            'due_day'         => fake()->optional()->numberBetween(1, 28),
            'description'     => fake()->optional()->sentence(),
            'is_active'       => true,
        ];
    }
}
