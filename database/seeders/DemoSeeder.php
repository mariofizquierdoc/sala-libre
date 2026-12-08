<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\BookingSeries;
use App\Models\Room;
use App\Models\User;
use App\Support\OfficeTime;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Sample data for local development only: `php artisan db:seed --class=DemoSeeder`.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);

        $admin = User::firstOrCreate(
            ['email' => 'demo@sala-libre.local'],
            ['name' => 'Admin Demo', 'password' => 'password', 'is_active' => true],
        );

        $colors = config('sala_libre.room_colors');
        $rooms = collect(['Sala 1', 'Sala 2', 'Sala de juntas'])->map(
            fn (string $name, int $i) => Room::firstOrCreate(['name' => $name], ['color' => $colors[$i]]),
        );

        $topics = ['Reunión de equipo', 'Entrevista', 'Llamada con cliente', 'Capacitación', 'Planificación', 'Revisión de proyecto'];
        $monday = OfficeTime::today()->startOfWeek(CarbonImmutable::MONDAY);

        for ($week = 0; $week < 2; $week++) {
            for ($day = 0; $day < 5; $day++) {
                $date = $monday->addWeeks($week)->addDays($day)->toDateString();

                foreach ([9, 11, 14] as $hour) {
                    if (fake()->boolean(50)) {
                        $start = OfficeTime::fromDateAndTime($date, sprintf('%02d:00', $hour));
                        Booking::create([
                            'room_id' => $rooms->random()->id,
                            'starts_at' => $start,
                            'ends_at' => $start->addMinutes(fake()->randomElement([45, 60, 90])),
                            'description' => fake()->randomElement($topics),
                            'created_by' => $admin->id,
                        ]);
                    }
                }
            }
        }

        // A weekly series: Tuesdays 08:30–09:30 in the first room, for four weeks.
        $series = BookingSeries::create([
            'room_id' => $rooms[0]->id,
            'weekdays' => [2],
            'start_time' => '08:30',
            'end_time' => '09:30',
            'description' => 'Reunión semanal',
            'start_date' => $monday->toDateString(),
            'end_date' => $monday->addWeeks(4)->toDateString(),
            'created_by' => $admin->id,
        ]);

        for ($week = 0; $week < 4; $week++) {
            $date = $monday->addWeeks($week)->addDay()->toDateString();
            Booking::create([
                'room_id' => $series->room_id,
                'series_id' => $series->id,
                'starts_at' => OfficeTime::fromDateAndTime($date, '08:30'),
                'ends_at' => OfficeTime::fromDateAndTime($date, '09:30'),
                'description' => $series->description,
                'created_by' => $admin->id,
            ]);
        }
    }
}
