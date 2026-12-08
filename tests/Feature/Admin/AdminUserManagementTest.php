<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->me = User::factory()->create(['name' => 'Yo']);
    $this->actingAs($this->me);
});

it('lists admins and marks the current one', function () {
    User::factory()->create(['name' => 'Otra']);

    $this->get(route('admin.admins.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/admins/index')
            ->has('admins', 2)
            ->where('admins.0.is_self', fn ($v) => is_bool($v)));
});

it('creates an admin with a temporary password', function () {
    $this->post(route('admin.admins.store'), [
        'name' => 'Luis',
        'email' => 'Luis@Oficina.EC',
        'password' => 'temporal-123',
        'password_confirmation' => 'temporal-123',
    ])->assertRedirect(route('admin.admins.index'));

    $luis = User::where('email', 'luis@oficina.ec')->firstOrFail();

    expect($luis->must_change_password)->toBeTrue()
        ->and($luis->is_active)->toBeTrue()
        ->and(Hash::check('temporal-123', $luis->password))->toBeTrue();
});

it('validates new admins', function () {
    $this->post(route('admin.admins.store'), [
        'name' => '',
        'email' => $this->me->email,
        'password' => 'a',
        'password_confirmation' => 'b',
    ])->assertSessionHasErrors(['name', 'email', 'password']);
});

it('edits name and email without touching the password', function () {
    $other = User::factory()->create();

    $this->put(route('admin.admins.update', $other), ['name' => 'Nuevo', 'email' => 'nuevo@oficina.ec'])
        ->assertRedirect(route('admin.admins.index'));

    $other->refresh();
    expect($other->name)->toBe('Nuevo')
        ->and($other->must_change_password)->toBeFalse()
        ->and(Hash::check('password', $other->password))->toBeTrue();
});

it('resets a temporary password', function () {
    $other = User::factory()->create();

    $this->put(route('admin.admins.update', $other), [
        'name' => $other->name,
        'email' => $other->email,
        'password' => 'otra-temporal-9',
        'password_confirmation' => 'otra-temporal-9',
    ]);

    $other->refresh();
    expect($other->must_change_password)->toBeTrue()
        ->and(Hash::check('otra-temporal-9', $other->password))->toBeTrue();
});

it('deactivates and reactivates another admin', function () {
    $other = User::factory()->create();

    $this->patch(route('admin.admins.status', $other), ['is_active' => false])->assertSessionHasNoErrors();
    expect($other->refresh()->is_active)->toBeFalse();

    $this->patch(route('admin.admins.status', $other), ['is_active' => true])->assertSessionHasNoErrors();
    expect($other->refresh()->is_active)->toBeTrue();
});

it('does not let admins deactivate themselves', function () {
    User::factory()->create();

    $this->patch(route('admin.admins.status', $this->me), ['is_active' => false])
        ->assertSessionHasErrors(['is_active' => 'No puedes desactivar tu propia cuenta.']);

    expect($this->me->refresh()->is_active)->toBeTrue();
});
