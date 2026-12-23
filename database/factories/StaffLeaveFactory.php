<?php

namespace Database\Factories;

use App\Modules\School\Models\StaffLeave;
use Illuminate\Database\Eloquent\Factories\Factory;

class StaffLeaveFactory extends Factory
{
    protected $model = StaffLeave::class;

    public function definition(): array
    {
        $start = fake()->dateTimeBetween('-3 months', '+1 month');
        $end   = fake()->dateTimeBetween($start, (clone $start)->modify('+14 days'));

        return [
            'user_id'    => null,
            'school_id'  => null,
            'type'       => fake()->randomElement(['annual', 'sick', 'unpaid', 'other']),
            'start_date' => $start->format('Y-m-d'),
            'end_date'   => $end->format('Y-m-d'),
            'status'     => 'pending',
            'reason'     => fake()->optional()->sentence(),
        ];
    }

    public function approved(): static
    {
        return $this->state(['status' => 'approved']);
    }
}
