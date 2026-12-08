<?php

namespace Database\Seeders;

use App\Models\Room;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Production-safe seed: the office starts with one room. Admins are created
     * with `php artisan app:create-admin`. For sample data, run DemoSeeder.
     */
    public function run(): void
    {
        if (Room::withTrashed()->doesntExist()) {
            Room::create([
                'name' => 'Sala 1',
                'color' => config('sala_libre.room_colors')[0],
            ]);
        }
    }
}
