<?php

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

it('renders the login screen', function () {
    $this->get(route('login'))->assertOk();
});

it('logs admins in and sends them to the admin calendar', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('admin.calendar', absolute: false));

    $this->assertAuthenticatedAs($user);
});

it('rejects a wrong password', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password']);

    $this->assertGuest();
});

it('rejects deactivated admins with a clear message', function () {
    $user = User::factory()->inactive()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors(['email' => 'Esta cuenta está desactivada.']);

    $this->assertGuest();
});

it('logs out an admin deactivated mid-session', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    $user->update(['is_active' => false]);

    $this->get(route('admin.calendar'))->assertRedirect(route('login'));
    $this->assertGuest();
});

it('logs out', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('logout'))->assertRedirect(route('home'));

    $this->assertGuest();
});

it('rate limits login attempts', function () {
    $user = User::factory()->create();
    RateLimiter::increment(md5('login'.implode('|', [$user->email, '127.0.0.1'])), amount: 5);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password'])
        ->assertTooManyRequests();
});

it('has no public registration, email verification or two-factor routes', function (string $uri) {
    $this->get($uri)->assertNotFound();
})->with(['/register', '/email/verify', '/two-factor-challenge']);
