<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admins created with a temporary password must change it before using the admin area.
 */
class EnsurePasswordIsChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->must_change_password) {
            if ($request->expectsJson()) {
                abort(403, 'Debes cambiar tu contraseña temporal antes de continuar.');
            }

            Inertia::flash('toast', [
                'type' => 'warning',
                'message' => 'Debes cambiar tu contraseña temporal antes de continuar.',
            ]);

            return to_route('security.edit');
        }

        return $next($request);
    }
}
