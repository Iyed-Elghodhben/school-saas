<?php

namespace Database\Factories;

use App\Modules\Academic\Models\TimetableSlot;
use Illuminate\Database\Eloquent\Factories\Factory;

class TimetableSlotFactory extends Factory
{
    protected $model = TimetableSlot::class;

    public function definition(): array
    {
        $hour  = fake()->numberBetween(8, 14);
        $start = sprintf('%02d:00', $hour);
        $end   = sprintf('%02d:00', $hour + 2);

        return [
            'school_id'        => null,
            'academic_year_id' => null,
            'school_class_id'  => null,
            'subject_id'       => null,
            'teacher_id'       => null,
            'room_id'          => null,
            'day_of_week'      => fake()->numberBetween(1, 6),
            'start_time'       => $start,
            'end_time'         => $end,
        ];
    }
}
