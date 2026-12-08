<?php

namespace Database\Factories;

use App\Models\BookingSeries;
use App\Models\Room;
use App\Models\User;
use App\Support\OfficeTime;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookingSeries>
 */
class BookingSeriesFactory extends Factory
{
    public function definition(): array
    {
        $start = OfficeTime::today();

        return [
            'room_id' => Room::factory(),
            'weekdays' => [1, 3],
            'start_time' => '10:00',
            'end_time' => '11:00',
            'description' => fake()->sentence(3),
            'start_date' => $start->toDateString(),
            'end_date' => $start->addWeeks(4)->toDateString(),
            'created_by' => User::factory(),
            'updated_by' => null,
        ];
    }
}
