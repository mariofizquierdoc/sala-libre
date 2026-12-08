<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('creates an active admin', function () {
    $this->artisan('app:create-admin', ['--name' => 'Ana Pérez', '--email' => 'Ana@Oficina.ec'])
        ->expectsQuestion('Contraseña', 'secreto-largo-123')
        ->expectsQuestion('Confirmar contraseña', 'secreto-largo-123')
        ->assertSuccessful();

    $user = User::where('email', 'ana@oficina.ec')->firstOrFail();

    expect($user->is_active)->toBeTrue()
        ->and($user->role)->toBe(UserRole::Admin)
        ->and($user->must_change_password)->toBeFalse()
        ->and(Hash::check('secreto-largo-123', $user->password))->toBeTrue();
});

it('refuses mismatched passwords and duplicate emails', function () {
    User::factory()->create(['email' => 'ana@oficina.ec']);

    $this->artisan('app:create-admin', ['--name' => 'Ana', '--email' => 'ana@oficina.ec'])
        ->expectsQuestion('Contraseña', 'secreto-largo-123')
        ->expectsQuestion('Confirmar contraseña', 'otra-cosa-456')
        ->assertFailed();

    expect(User::count())->toBe(1);
});
