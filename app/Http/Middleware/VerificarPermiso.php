<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerificarPermiso
{
    public function handle(Request $request, Closure $next, string ...$permisos): Response
    {
        if (! $request->user()) {
            return $request->is('api/*') || $request->expectsJson()
                ? response()->json(['message' => 'No autenticado.'], 401)
                : redirect()->guest(route('login'));
        }
        $required = collect($permisos)->flatMap(fn (string $permission): array => preg_split('/[,|]/', $permission));
        abort_unless($required->contains(fn (string $permission): bool => $request->user()->hasPermission(trim($permission))), 403, 'No tienes permiso para esta operación.');

        return $next($request);
    }
}
