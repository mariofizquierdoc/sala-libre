<?php

namespace Database\Factories;

use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Sala '.fake()->unique()->numberBetween(1, 9999),
            'color' => fake()->randomElement(config('sala_libre.room_colors')),
            'description' => null,
        ];
    }

    public function hidden(): static
    {
        return $this->state(fn () => ['deleted_at' => now()]);
    }
}
