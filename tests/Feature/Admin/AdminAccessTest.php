<?php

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
