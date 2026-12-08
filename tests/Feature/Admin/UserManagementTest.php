<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->me = User::factory()->create(['name' => 'Yo']);
    $this->actingAs($this->me);
});

it('lists users with their role and marks the current one', function () {
    User::factory()->usuario()->create(['name' => 'Otra']);

    $this->get(route('admin.users.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/users/index')
            ->has('users', 2)
            ->where('users.0.name', 'Yo')
            ->where('users.0.role_label', 'Administrador')
            ->where('users.0.is_self', true)
            ->where('users.1.role_label', 'Usuario'));
});

it('redirects the old Administradores URL', function () {
    $this->get('/admin/administradores')->assertRedirect('/admin/usuarios');
});

it('creates a user with a role and a temporary password', function (string $role) {
    $this->post(route('admin.users.store'), [
        'name' => 'Luis',
        'email' => 'Luis@Oficina.EC',
        'role' => $role,
        'password' => 'temporal-123',
        'password_confirmation' => 'temporal-123',
    ])->assertRedirect(route('admin.users.index'));

    $luis = User::where('email', 'luis@oficina.ec')->firstOrFail();

    expect($luis->must_change_password)->toBeTrue()
        ->and($luis->is_active)->toBeTrue()
        ->and($luis->role)->toBe(UserRole::from($role))
        ->and(Hash::check('temporal-123', $luis->password))->toBeTrue();
})->with(['admin', 'user']);

it('validates new admins', function () {
    $this->post(route('admin.users.store'), [
        'name' => '',
        'email' => $this->me->email,
        'role' => 'superadmin',
        'password' => 'a',
        'password_confirmation' => 'b',
    ])->assertSessionHasErrors(['name', 'email', 'role', 'password']);
});

it('edits name and email without touching the password', function () {
    $other = User::factory()->create();

    $this->put(route('admin.users.update', $other), ['name' => 'Nuevo', 'email' => 'nuevo@oficina.ec', 'role' => 'admin'])
        ->assertRedirect(route('admin.users.index'));

    $other->refresh();
    expect($other->name)->toBe('Nuevo')
        ->and($other->must_change_password)->toBeFalse()
        ->and(Hash::check('password', $other->password))->toBeTrue();
});

it('resets a temporary password', function () {
    $other = User::factory()->create();

    $this->put(route('admin.users.update', $other), [
        'name' => $other->name,
        'email' => $other->email,
        'role' => 'admin',
        'password' => 'otra-temporal-9',
        'password_confirmation' => 'otra-temporal-9',
    ]);

    $other->refresh();
    expect($other->must_change_password)->toBeTrue()
        ->and(Hash::check('otra-temporal-9', $other->password))->toBeTrue();
});

it('deactivates and reactivates another admin', function () {
    $other = User::factory()->create();

    $this->patch(route('admin.users.status', $other), ['is_active' => false])->assertSessionHasNoErrors();
    expect($other->refresh()->is_active)->toBeFalse();

    $this->patch(route('admin.users.status', $other), ['is_active' => true])->assertSessionHasNoErrors();
    expect($other->refresh()->is_active)->toBeTrue();
});

it('does not let admins deactivate themselves', function () {
    User::factory()->create();

    $this->patch(route('admin.users.status', $this->me), ['is_active' => false])
        ->assertSessionHasErrors(['is_active' => 'No puedes desactivar tu propia cuenta.']);

    expect($this->me->refresh()->is_active)->toBeTrue();
});

it('promotes and demotes other accounts', function () {
    $other = User::factory()->usuario()->create();
    $update = fn (string $role) => $this->put(route('admin.users.update', $other), [
        'name' => $other->name,
        'email' => $other->email,
        'role' => $role,
    ]);

    $update('admin')->assertSessionHasNoErrors();
    expect($other->refresh()->role)->toBe(UserRole::Admin);

    $update('user')->assertSessionHasNoErrors();
    expect($other->refresh()->role)->toBe(UserRole::User);
});

it('does not let admins change their own role', function () {
    User::factory()->create();

    $this->put(route('admin.users.update', $this->me), [
        'name' => $this->me->name,
        'email' => $this->me->email,
        'role' => 'user',
    ])->assertSessionHasErrors(['role' => 'No puedes cambiar tu propio rol.']);

    expect($this->me->refresh()->role)->toBe(UserRole::Admin);

    // Saving your own profile with your current role is fine.
    $this->put(route('admin.users.update', $this->me), [
        'name' => 'Yo mismo',
        'email' => $this->me->email,
        'role' => 'admin',
    ])->assertSessionHasNoErrors();
});

it('lets admins deactivate users even when they are the only admin', function () {
    $usuario = User::factory()->usuario()->create();

    $this->patch(route('admin.users.status', $usuario), ['is_active' => false])->assertSessionHasNoErrors();

    expect($usuario->refresh()->is_active)->toBeFalse();
});
