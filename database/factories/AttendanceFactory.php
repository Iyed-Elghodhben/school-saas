<?php

namespace Database\Factories;

use App\Modules\Attendance\Models\Attendance;
use Illuminate\Database\Eloquent\Factories\Factory;

class AttendanceFactory extends Factory
{
    protected $model = Attendance::class;

    public function definition(): array
    {
        return [
            'school_id'         => null,
            'timetable_slot_id' => null,
            'student_id'        => null,
            'date'              => fake()->unique()->dateTimeBetween('-90 days', 'now')->format('Y-m-d'),
            'status'            => fake()->randomElement(['present', 'absent', 'late', 'early_departure']),
            'justified'         => false,
            'reason'            => null,
            'validated_by'      => null,
        ];
    }

    public function absent(): static
    {
        return $this->state(['status' => 'absent']);
    }

    public function justified(): static
    {
        return $this->state([
            'status'    => 'absent',
            'justified' => true,
            'reason'    => 'Certificat médical',
        ]);
    }
}
