<?php

namespace Database\Factories;

use App\Modules\Academic\Models\SchoolClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolClass>
 */
class SchoolClassFactory extends Factory
{
    protected $model = SchoolClass::class;

    public function definition(): array
    {
        $levels  = ['1P','2P','3P','4P','5P','6P','7','8','9','1S','2S','3S','4S'];
        $idx     = fake()->unique()->numberBetween(0, count($levels) - 1);
        $level   = $levels[$idx];
        $section = 'A';

        return [
            'school_id'        => null,
            'academic_year_id' => null,
            'level'            => $level,
            'section'          => $section,
            'name'             => "{$level} {$section}",
            'name_ar'          => null,
            'max_capacity'     => fake()->numberBetween(20, 35),
        ];
    }
}
