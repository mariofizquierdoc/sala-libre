<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAdminUserRequest;
use App\Http\Requests\Admin\UpdateAdminUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Admins manage other admins. All admins have the same permissions.
 */
class AdminUserController extends Controller
{
    public function index(Request $request): Response
    {
        $admins = User::query()
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get()
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_active' => $user->is_active,
                'must_change_password' => $user->must_change_password,
                'is_self' => $user->is($request->user()),
            ]);

        return Inertia::render('admin/admins/index', ['admins' => $admins]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/admins/form', [
            'admin' => null,
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    public function store(StoreAdminUserRequest $request): RedirectResponse
    {
        $user = User::create([
            ...$request->safe()->only(['name', 'email', 'password']),
            'is_active' => true,
            'must_change_password' => true,
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Administrador creado. Comparte la contraseña temporal de forma segura.',
        ]);

        return to_route('admin.admins.index');
    }

    public function edit(User $user): Response
    {
        return Inertia::render('admin/admins/form', [
            'admin' => $user->only(['id', 'name', 'email']),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    public function update(UpdateAdminUserRequest $request, User $user): RedirectResponse
    {
        $user->fill($request->safe()->only(['name', 'email']));

        if ($request->filled('password')) {
            $user->password = $request->string('password')->toString();
            $user->must_change_password = true;
        }

        $user->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Administrador actualizado.']);

        return to_route('admin.admins.index');
    }

    /**
     * Activate or deactivate an admin. You cannot deactivate yourself or the last active admin.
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
            if ($user->is_active && User::active()->count() <= 1) {
                throw ValidationException::withMessages(['is_active' => 'Debe quedar al menos un administrador activo.']);
            }
        }

        $user->update(['is_active' => $active]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $active ? 'Administrador activado.' : 'Administrador desactivado.',
        ]);

        return to_route('admin.admins.index');
    }
}
