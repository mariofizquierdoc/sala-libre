<?php

use App\Models\Room;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('redirects guests from the admin area to login', function () {
    $this->get(route('admin.calendar'))->assertRedirect(route('login'));
});

it('lets active admins into the admin area', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.calendar'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/calendar'));
});

it('forces a temporary password to be changed before using the admin area', function () {
    $user = User::factory()->withTemporaryPassword()->create();

    $this->actingAs($user)
        ->get(route('admin.calendar'))
        ->assertRedirect(route('security.edit'));

    // The password page itself stays reachable.
    $this->actingAs($user)
        ->get(route('security.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('mustChangePassword', true));
});

it('shares office settings with every page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.calendar'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('office.timezone', 'America/Guayaquil')
            ->where('office.businessHours.start', '08:00')
            ->has('office.roomColors', 10));
});

it('lets users into the calendar', function () {
    $this->actingAs(User::factory()->usuario()->create())
        ->get(route('admin.calendar'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/calendar'));
});

it('keeps users out of room and user management', function (string $method, string $route, bool $withRoom, bool $withUser) {
    $room = Room::factory()->create();
    $other = User::factory()->create();
    $params = array_filter(['room' => $withRoom ? $room->id : null, 'user' => $withUser ? $other->id : null]);

    $this->actingAs(User::factory()->usuario()->create())
        ->json($method, route($route, $params))
        ->assertForbidden();

    expect($room->fresh()?->trashed())->toBeFalse();
})->with([
    ['GET', 'admin.rooms.index', false, false],
    ['GET', 'admin.rooms.create', false, false],
    ['POST', 'admin.rooms.store', false, false],
    ['GET', 'admin.rooms.edit', true, false],
    ['PUT', 'admin.rooms.update', true, false],
    ['DELETE', 'admin.rooms.destroy', true, false],
    ['POST', 'admin.rooms.restore', true, false],
    ['GET', 'admin.users.index', false, false],
    ['GET', 'admin.users.create', false, false],
    ['POST', 'admin.users.store', false, false],
    ['GET', 'admin.users.edit', false, true],
    ['PUT', 'admin.users.update', false, true],
    ['PATCH', 'admin.users.status', false, true],
]);

it('still lets admins manage rooms and users', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)->get(route('admin.rooms.index'))->assertOk();
    $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
});

it('tells the frontend whether the user is an admin', function (bool $admin) {
    $user = $admin ? User::factory()->create() : User::factory()->usuario()->create();

    $this->actingAs($user)
        ->get(route('admin.calendar'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.isAdmin', $admin));
})->with([true, false]);

it('sends signed-in accounts from the login page to the panel, not the public page', function (bool $admin) {
    $user = $admin ? User::factory()->create() : User::factory()->usuario()->create();

    $this->actingAs($user)->get(route('login'))->assertRedirect(route('admin.calendar'));
})->with(['admin' => true, 'usuario' => false]);

it('sends signed-in accounts from the forgot-password page to the panel', function () {
    config(['sala_libre.password_reset' => true]);

    $this->actingAs(User::factory()->create())
        ->get(route('password.request'))
        ->assertRedirect(route('admin.calendar'));
});
