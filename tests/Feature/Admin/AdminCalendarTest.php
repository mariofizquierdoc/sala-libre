<?php

use App\Models\Room;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('shows the admin calendar with active rooms', function () {
    Room::factory()->create(['name' => 'Sala 1']);
    Room::factory()->hidden()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('admin.calendar'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/calendar')
            ->has('rooms', 1)
            ->where('rooms.0.name', 'Sala 1')
            ->where('hasDeletedRooms', true));
});
