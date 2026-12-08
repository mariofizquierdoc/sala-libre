<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

/**
 * Creates "Usuario" accounts for the Guayaquil staff. Manual only: DatabaseSeeder does not call it.
 *
 * Reads storage/app/private/usuarios-guayaquil.csv (git-ignored; copy it to the server first):
 * one row per person, no header, "Full name,email-prefix". Every account gets
 * <prefix>@medecsa.com, the shared password typed when running, and must change it on first login.
 * Emails that already exist are skipped and left untouched, so running it again is safe.
 *
 *   php artisan db:seed --class=UsuariosGuayaquilSeeder            (local)
 *   sudo -u www-data php artisan db:seed --class=UsuariosGuayaquilSeeder --force   (production)
 */
class UsuariosGuayaquilSeeder extends Seeder
{
    public const FILE = 'usuarios-guayaquil.csv';

    public const EMAIL_DOMAIN = '@medecsa.com';

    public function run(): void
    {
        $console = $this->command ?? throw new RuntimeException('Ejecuta este seeder con php artisan db:seed.');
        $disk = Storage::disk('local');

        if (! $disk->exists(self::FILE)) {
            $console->error('No se encontró '.$disk->path(self::FILE).'. Copia allí el CSV (nombre,prefijo) y vuelve a ejecutar.');

            return;
        }

        [$rows, $invalid] = $this->parse((string) $disk->get(self::FILE));

        $password = $this->askPassword($console);

        if ($password === null) {
            return;
        }

        /** Lowercased emails already in use, as keys. */
        $existing = [];

        foreach (User::query()->pluck('email') as $email) {
            $existing[mb_strtolower($email)] = true;
        }

        $hash = Hash::make($password);
        $created = [];
        $skipped = [];

        DB::transaction(function () use ($rows, $hash, &$existing, &$created, &$skipped) {
            foreach ($rows as [$name, $email]) {
                if (isset($existing[$email])) {
                    $skipped[] = $email;

                    continue;
                }

                // The "hashed" cast keeps an existing hash as is: one bcrypt run for everyone.
                User::create([
                    'name' => $name,
                    'email' => $email,
                    'password' => $hash,
                    'role' => UserRole::User,
                    'is_active' => true,
                    'must_change_password' => true,
                ])->forceFill(['email_verified_at' => now()])->save();

                $existing[$email] = true;
                $created[] = $email;
            }
        });

        $console->info('Creados: '.count($created));
        $console->line('Omitidos (correo ya registrado): '.count($skipped));

        foreach ($skipped as $email) {
            $console->line("  - {$email}");
        }

        $console->line('Filas inválidas: '.count($invalid));

        foreach ($invalid as $message) {
            $console->warn("  - {$message}");
        }
    }

    /**
     * @return array{0: list<array{0: string, 1: string}>, 1: list<string>} Valid [name, email] rows, and messages for invalid ones.
     */
    private function parse(string $contents): array
    {
        $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents) ?? $contents;
        $rows = [];
        $invalid = [];

        foreach (preg_split('/\r\n|\r|\n/', $contents) ?: [] as $index => $line) {
            if (trim($line) === '') {
                continue;
            }

            $columns = str_getcsv($line, escape: '');
            $name = trim((string) ($columns[0] ?? ''));
            $prefix = trim((string) ($columns[1] ?? ''));
            $lineNumber = $index + 1;

            if ($name === '' || preg_match('/^[A-Za-z0-9._-]+$/', $prefix) !== 1) {
                $invalid[] = "Línea {$lineNumber}: «{$line}»";

                continue;
            }

            $rows[] = [$name, mb_strtolower($prefix).self::EMAIL_DOMAIN];
        }

        return [$rows, $invalid];
    }

    private function askPassword(Command $console): ?string
    {
        $password = (string) $console->secret('Contraseña genérica para las cuentas nuevas');
        $confirmation = (string) $console->secret('Confirmar contraseña');

        $validator = Validator::make(
            ['password' => $password, 'password_confirmation' => $confirmation],
            ['password' => ['required', 'string', Password::defaults(), 'confirmed']],
            [],
            ['password' => 'contraseña'],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $console->error($error);
            }
            $console->error('No se creó ninguna cuenta.');

            return null;
        }

        return $password;
    }
}
