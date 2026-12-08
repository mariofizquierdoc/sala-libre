<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use App\Support\OfficeTime;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    public function definition(): array
    {
        // A random weekday next week, on the hour, 1–2 hours long, inside office hours.
        $day = OfficeTime::today()->next(CarbonImmutable::MONDAY)->addDays(fake()->numberBetween(0, 4));
        $startHour = fake()->numberBetween(8, 16);
        $start = OfficeTime::toUtc($day->toDateString().sprintf(' %02d:00', $startHour));

        return [
            'room_id' => Room::factory(),
            'series_id' => null,
            'starts_at' => $start,
            'ends_at' => $start->addHours(fake()->numberBetween(1, 2)),
            'description' => fake()->sentence(3),
            'status' => 'approved',
            'created_by' => User::factory(),
            'updated_by' => null,
        ];
    }

    /**
     * Place the booking at an office-time date and times, e.g. at('2026-10-05', '10:00', '11:00').
     */
    public function at(string $date, string $start, string $end): static
    {
        return $this->state(fn () => [
            'starts_at' => OfficeTime::fromDateAndTime($date, $start),
            'ends_at' => OfficeTime::fromDateAndTime($date, $end),
        ]);
    }
}
