<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

it('makes every existing account an admin and defaults new rows to user', function () {
    $migration = require database_path('migrations/2026_12_09_000001_add_role_to_users_table.php');
    $migration->down();

    $row = fn (string $email) => [
        'name' => 'Persona',
        'email' => $email,
        'password' => 'x',
        'created_at' => now(),
        'updated_at' => now(),
    ];

    DB::table('users')->insert($row('antes@oficina.ec'));
    $migration->up();
    DB::table('users')->insert($row('despues@oficina.ec'));

    expect(DB::table('users')->where('email', 'antes@oficina.ec')->value('role'))->toBe('admin')
        ->and(DB::table('users')->where('email', 'despues@oficina.ec')->value('role'))->toBe('user');
});

it('only lets admins through the admin gate', function () {
    $admin = User::factory()->create();
    $usuario = User::factory()->usuario()->create();

    expect($admin->role)->toBe(UserRole::Admin)
        ->and($admin->isAdmin())->toBeTrue()
        ->and($usuario->isAdmin())->toBeFalse()
        ->and(Gate::forUser($admin)->allows('admin'))->toBeTrue()
        ->and(Gate::forUser($usuario)->allows('admin'))->toBeFalse()
        ->and(User::admins()->pluck('id')->all())->toBe([$admin->id]);
});
