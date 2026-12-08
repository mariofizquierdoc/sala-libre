<?php

namespace App\Console\Commands;

use App\Concerns\PasswordValidationRules;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CreateAdmin extends Command
{
    use PasswordValidationRules;

    protected $signature = 'app:create-admin {--name= : Full name} {--email= : Email address used to log in}';

    protected $description = 'Create an active administrator (used for the first admin on a new install)';

    public function handle(): int
    {
        $name = $this->option('name') ?: text('Nombre', required: true);
        $email = Str::lower($this->option('email') ?: text('Correo electrónico', required: true));
        $password = password('Contraseña', required: true);
        $confirmation = password('Confirmar contraseña', required: true);

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirmation],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => $this->passwordRules(),
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        User::create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => UserRole::Admin,
            'is_active' => true,
            'must_change_password' => false,
        ])->forceFill(['email_verified_at' => now()])->save();

        $this->components->info("Administrador {$email} creado.");

        return self::SUCCESS;
    }
}
