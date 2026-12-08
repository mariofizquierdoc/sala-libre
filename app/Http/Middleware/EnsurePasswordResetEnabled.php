<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hides Fortify's "forgot password" routes (404) when password reset is turned off,
 * e.g. on a server without email. The routes stay registered so the frontend build
 * can always generate its helpers for them.
 */
class EnsurePasswordResetEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (
            ! config()->boolean('sala_libre.password_reset')
            && $request->routeIs('password.request', 'password.email', 'password.reset', 'password.update')
        ) {
            abort(404);
        }

        return $next($request);
    }
}
