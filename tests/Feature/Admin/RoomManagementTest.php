<?php

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    $this->colors = config('sala_libre.room_colors');
});

afterEach(fn () => CarbonImmutable::setTestNow());

it('lists active and hidden rooms with their future booking counts', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-10-07 12:00', 'America/Guayaquil'));
    $room = Room::factory()->create(['name' => 'Sala A']);
    Booking::factory()->for($room)->at('2026-10-05', '10:00', '11:00')->create(); // past
    Booking::factory()->for($room)->at('2026-10-09', '10:00', '11:00')->create(); // future
    Room::factory()->hidden()->create(['name' => 'Sala Vieja']);

    $this->get(route('admin.rooms.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/rooms/index')
            ->has('rooms', 1)
            ->where('rooms.0.name', 'Sala A')
            ->where('rooms.0.future_bookings_count', 1)
            ->has('hiddenRooms', 1)
            ->where('hiddenRooms.0.name', 'Sala Vieja'));
});

it('suggests the first color not used by an active room', function () {
    Room::factory()->create(['color' => $this->colors[0]]);

    $this->get(route('admin.rooms.create'))
        ->assertInertia(fn (Assert $page) => $page->where('defaultColor', $this->colors[1]));
});

it('creates a room', function () {
    $this->post(route('admin.rooms.store'), [
        'name' => '  Sala de juntas ',
        'color' => $this->colors[2],
        'description' => 'Proyector y 10 sillas',
    ])->assertRedirect(route('admin.rooms.index'));

    $room = Room::sole();
    expect($room->name)->toBe('Sala de juntas')
        ->and($room->color)->toBe($this->colors[2])
        ->and($room->description)->toBe('Proyector y 10 sillas');
});

it('rejects colors outside the palette and duplicate names, even of hidden rooms', function () {
    Room::factory()->hidden()->create(['name' => 'Sala 1']);

    $this->post(route('admin.rooms.store'), ['name' => 'Sala 1', 'color' => '#000000'])
        ->assertSessionHasErrors(['name', 'color']);

    expect(Room::withTrashed()->count())->toBe(1);
});

it('updates a room, keeping its own name allowed', function () {
    $room = Room::factory()->create(['name' => 'Sala 1', 'color' => $this->colors[0]]);

    $this->put(route('admin.rooms.update', $room), ['name' => 'Sala 1', 'color' => $this->colors[3]])
        ->assertSessionHasNoErrors();

    expect($room->refresh()->color)->toBe($this->colors[3]);
});

it('hides a room on delete and restores it', function () {
    $room = Room::factory()->create();

    $this->delete(route('admin.rooms.destroy', $room))->assertRedirect(route('admin.rooms.index'));
    expect($room->refresh()->trashed())->toBeTrue()
        ->and(Room::count())->toBe(0);

    $this->post(route('admin.rooms.restore', $room))->assertRedirect(route('admin.rooms.index'));
    expect($room->refresh()->trashed())->toBeFalse();
});
