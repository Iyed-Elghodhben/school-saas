<?php

namespace Database\Factories;

use App\Modules\School\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<School>
 */
class SchoolFactory extends Factory
{
    protected $model = School::class;

    public function definition(): array
    {
        $name = fake()->company();

        return [
            'name'    => $name,
            'name_ar' => null,
            'slug'    => fake()->unique()->slug(3),
            'email'   => fake()->companyEmail(),
            'phone'   => '+216' . fake()->numerify('########'),
            'city'    => fake()->randomElement(['Tunis', 'Sfax', 'Sousse', 'Monastir']),
            'plan'    => 'starter',
            'status'  => 'active',
        ];
    }

    public function trial(): static
    {
        return $this->state([
            'status'        => 'trial',
            'trial_ends_at' => now()->addDays(90),
        ]);
    }
}
