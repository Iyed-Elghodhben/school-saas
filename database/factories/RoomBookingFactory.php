<?php

namespace Database\Factories;

use App\Modules\Academic\Models\RoomBooking;
use Illuminate\Database\Eloquent\Factories\Factory;

class RoomBookingFactory extends Factory
{
    protected $model = RoomBooking::class;

    public function definition(): array
    {
        return [
            'school_id'  => null,
            'room_id'    => null,
            'booked_by'  => null,
            'title'      => fake()->sentence(3),
            'date'       => fake()->dateTimeBetween('now', '+30 days')->format('Y-m-d'),
            'start_time' => '09:00',
            'end_time'   => '10:00',
            'notes'      => null,
        ];
    }
}
