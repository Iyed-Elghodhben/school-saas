<?php

namespace Database\Factories;

use App\Modules\Academic\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

class RoomFactory extends Factory
{
    protected $model = Room::class;

    public function definition(): array
    {
        static $counter = 0;
        $counter++;

        return [
            'school_id'    => null,
            'name'         => 'Salle ' . $counter,
            'type'         => fake()->randomElement(['classroom', 'lab', 'gym', 'library', 'other']),
            'capacity'     => fake()->numberBetween(20, 40),
            'equipment'    => null,
            'is_available' => true,
        ];
    }

    public function unavailable(): static
    {
        return $this->state(['is_available' => false]);
    }
}
