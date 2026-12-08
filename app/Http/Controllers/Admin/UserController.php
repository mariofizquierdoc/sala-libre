<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Admins manage every account: administrators (bookings, rooms and users) and
 * users (only the bookings they created).
 */
class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $users = User::query()
            ->orderByDesc('is_active')
            ->orderBy('role')
            ->orderBy('name')
            ->get()
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'role_label' => $user->role->label(),
                'is_active' => $user->is_active,
                'must_change_password' => $user->must_change_password,
                'is_self' => $user->is($request->user()),
            ]);

        return Inertia::render('admin/users/index', ['users' => $users]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/users/form', [
            'user' => null,
            ...$this->formOptions(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $user = User::create([
            ...$request->safe()->only(['name', 'email', 'password', 'role']),
            'is_active' => true,
            'must_change_password' => true,
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Usuario creado. Comparte la contraseña temporal de forma segura.',
        ]);

        return to_route('admin.users.index');
    }

    public function edit(Request $request, User $user): Response
    {
        return Inertia::render('admin/users/form', [
            'user' => [
                ...$user->only(['id', 'name', 'email']),
                'role' => $user->role->value,
                'is_self' => $user->is($request->user()),
            ],
            ...$this->formOptions(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $user->fill($request->safe()->only(['name', 'email', 'role']));

        if ($request->filled('password')) {
            $user->password = $request->string('password')->toString();
            $user->must_change_password = true;
        }

        $user->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Usuario actualizado.']);

        return to_route('admin.users.index');
    }

    /**
     * Activate or deactivate an account. You cannot deactivate yourself or the last active admin.
     */
    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        $active = $request->validate(['is_active' => ['required', 'boolean']])['is_active'];

        if (! $active) {
            if ($user->is($request->user())) {
                throw ValidationException::withMessages(['is_active' => 'No puedes desactivar tu propia cuenta.']);
            }

            // Safety net: the acting admin is always active and cannot deactivate themselves,
            // so this only matters if that ever changes (e.g. a future console or API path).
            if ($user->is_active && $user->isAdmin() && User::active()->admins()->count() <= 1) {
                throw ValidationException::withMessages(['is_active' => 'Debe quedar al menos un administrador activo.']);
            }
        }

        $user->update(['is_active' => $active]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $active ? 'Usuario activado.' : 'Usuario desactivado.',
        ]);

        return to_route('admin.users.index');
    }

    /**
     * @return array{roles: list<array{value: string, label: string}>, passwordRules: string}
     */
    private function formOptions(): array
    {
        return [
            'roles' => array_map(
                fn (UserRole $role) => ['value' => $role->value, 'label' => $role->label()],
                UserRole::cases(),
            ),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ];
    }
}
