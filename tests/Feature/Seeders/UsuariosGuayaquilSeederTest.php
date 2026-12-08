<?php

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UsuariosGuayaquilSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
});

function seedGuayaquil(string $password = 'secreto-largo-123', ?string $confirmation = null)
{
    return test()->artisan('db:seed', ['--class' => UsuariosGuayaquilSeeder::class])
        ->expectsQuestion('Contraseña genérica para las cuentas nuevas', $password)
        ->expectsQuestion('Confirmar contraseña', $confirmation ?? $password);
}

function guayaquilCsv(string $contents): void
{
    Storage::disk('local')->put(UsuariosGuayaquilSeeder::FILE, $contents);
}

it('creates Usuario accounts that must change the shared password', function () {
    guayaquilCsv("\xEF\xBB\xBFMaría Galárraga,mgalarraga\r\nPedro Núñez,Pedro.Nunez\n");

    seedGuayaquil()->expectsOutputToContain('Creados: 2')->assertSuccessful();

    $maria = User::where('email', 'mgalarraga@medecsa.com')->firstOrFail();

    expect(User::count())->toBe(2)
        ->and($maria->name)->toBe('María Galárraga')
        ->and($maria->role)->toBe(UserRole::User)
        ->and($maria->is_active)->toBeTrue()
        ->and($maria->must_change_password)->toBeTrue()
        ->and($maria->email_verified_at)->not->toBeNull()
        ->and(Hash::check('secreto-largo-123', $maria->password))->toBeTrue()
        ->and(User::where('email', 'pedro.nunez@medecsa.com')->value('name'))->toBe('Pedro Núñez');
});

it('skips emails that already exist without touching them', function () {
    $existing = User::factory()->create(['name' => 'Ya Existe', 'email' => 'jheredia@medecsa.com']);
    guayaquilCsv("Jessica Heredia,JHeredia\nKathia Guerrero,kguerrero\n");

    seedGuayaquil()
        ->expectsOutputToContain('Creados: 1')
        ->expectsOutputToContain('Omitidos (correo ya registrado): 1')
        ->assertSuccessful();

    $existing->refresh();

    expect(User::count())->toBe(2)
        ->and($existing->name)->toBe('Ya Existe')
        ->and($existing->role)->toBe(UserRole::Admin)
        ->and($existing->must_change_password)->toBeFalse()
        ->and(Hash::check('password', $existing->password))->toBeTrue();
});

it('is safe to run twice', function () {
    guayaquilCsv("Jessica Heredia,jheredia\nKathia Guerrero,kguerrero\n");

    seedGuayaquil()->assertSuccessful();
    seedGuayaquil('otra-clave-larga-456')
        ->expectsOutputToContain('Creados: 0')
        ->expectsOutputToContain('Omitidos (correo ya registrado): 2')
        ->assertSuccessful();

    expect(User::count())->toBe(2)
        ->and(Hash::check('secreto-largo-123', User::firstOrFail()->password))->toBeTrue();
});

it('skips blank lines, invalid rows and duplicates within the file', function () {
    guayaquilCsv("Jessica Heredia,jheredia\n\n,sinnombre\nSin Prefijo,\nCorreo Raro,a b@x\nJessica Otra,jheredia\n");

    seedGuayaquil()
        ->expectsOutputToContain('Creados: 1')
        ->expectsOutputToContain('Omitidos (correo ya registrado): 1')
        ->expectsOutputToContain('Filas inválidas: 3')
        ->assertSuccessful();

    expect(User::pluck('email')->all())->toBe(['jheredia@medecsa.com']);
});

it('creates nothing when the file is missing', function () {
    $this->artisan('db:seed', ['--class' => UsuariosGuayaquilSeeder::class])
        ->expectsOutputToContain('No se encontró')
        ->assertSuccessful();

    expect(User::count())->toBe(0);
});

it('creates nothing when the password confirmation does not match', function () {
    guayaquilCsv("Jessica Heredia,jheredia\n");

    seedGuayaquil('secreto-largo-123', 'otra-cosa-456')
        ->expectsOutputToContain('No se creó ninguna cuenta.')
        ->assertSuccessful();

    expect(User::count())->toBe(0);
});

it('is not part of the regular seed', function () {
    guayaquilCsv("Jessica Heredia,jheredia\n");

    $this->seed(DatabaseSeeder::class);

    expect(User::count())->toBe(0);
});
