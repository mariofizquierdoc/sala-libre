<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('hides password reset when it is turned off', function () {
    config(['sala_libre.password_reset' => false]);
    $user = User::factory()->create();

    $this->get(route('login'))
        ->assertInertia(fn (Assert $page) => $page->where('canResetPassword', false));

    $this->get(route('password.request'))->assertNotFound();
    $this->post(route('password.email'), ['email' => $user->email])->assertNotFound();
    $this->get(route('password.reset', ['token' => 'x']))->assertNotFound();
    $this->post(route('password.update'), [])->assertNotFound();

    // Login itself is unaffected.
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/admin');
});

it('offers password reset when it is turned on', function () {
    config(['sala_libre.password_reset' => true]);

    $this->get(route('login'))
        ->assertInertia(fn (Assert $page) => $page->where('canResetPassword', true));
    $this->get(route('password.request'))->assertOk();
});
