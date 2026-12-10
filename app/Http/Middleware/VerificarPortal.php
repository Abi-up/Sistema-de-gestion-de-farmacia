<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerificarPortal
{
    public function handle(Request $request, Closure $next, string $type): Response
    {
        if (! $request->user()) {
            if ($request->is('api/*') || $request->expectsJson()) {
                abort(401, 'Debes iniciar sesión.');
            }

            return redirect()->route($type === 'CLIENTE' ? 'clientes.login' : 'login');
        }

        abort_unless($request->user()->tipo_cuenta === $type, 403, 'Tu cuenta no tiene acceso a este portal.');
        abort_unless($request->user()->estado === 'ACTIVO', 403, 'Tu cuenta está inactiva.');

        return $next($request);
    }
}
