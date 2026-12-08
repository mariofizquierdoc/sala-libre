<?php

use App\Models\Room;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('shows the public calendar without login, with active rooms only', function () {
    Room::factory()->create(['name' => 'Sala B']);
    Room::factory()->create(['name' => 'Sala A']);
    Room::factory()->hidden()->create(['name' => 'Vieja']);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/calendar')
            ->where('rooms.0.name', 'Sala A')
            ->where('rooms.1.name', 'Sala B')
            ->has('rooms', 2)
            ->where('hasDeletedRooms', true)
            ->where('office.timezone', 'America/Guayaquil'));
});

it('reports when there are no deleted rooms', function () {
    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('rooms', 0)
            ->where('hasDeletedRooms', false));
});

it('tells the public page whether someone is signed in', function () {
    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.user', null));

    $user = User::factory()->create(['name' => 'Ana']);

    $this->actingAs($user)
        ->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.user.name', 'Ana'));
});
