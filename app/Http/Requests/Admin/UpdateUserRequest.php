<?php

namespace App\Http\Requests\Admin;

use App\Concerns\ProfileValidationRules;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class UpdateUserRequest extends FormRequest
{
    use ProfileValidationRules;

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower((string) $this->input('email'))]);
    }

    /**
     * Name, email and role, plus an optional new temporary password ("Restablecer contraseña temporal").
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...$this->profileRules($this->target()->id),
            'role' => ['required', Rule::enum(UserRole::class)],
            'password' => ['nullable', 'string', Password::default(), 'confirmed'],
        ];
    }

    /**
     * Nobody changes their own role, and the last active admin cannot be demoted.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $role = $this->enum('role', UserRole::class);
                $user = $this->target();

                if ($validator->errors()->has('role') || $role === null || $role === $user->role) {
                    return;
                }

                if ($user->is($this->user())) {
                    $validator->errors()->add('role', 'No puedes cambiar tu propio rol.');
                } elseif ($user->isAdmin() && $user->is_active && User::active()->admins()->count() <= 1) {
                    $validator->errors()->add('role', 'Debe quedar al menos un administrador activo.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['password' => 'contraseña temporal', 'role' => 'rol'];
    }

    private function target(): User
    {
        /** @var User $user */
        $user = $this->route('user');

        return $user;
    }
}
