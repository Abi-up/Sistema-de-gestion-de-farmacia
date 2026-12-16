<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class VerificarSesionActiva
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ($user->estado !== 'ACTIVO'
            || (int) $request->session()->get('auth_session_version', $user->session_version) !== $user->session_version)) {
            $login = $user->tipo_cuenta === 'CLIENTE' ? 'clientes.login' : 'login';
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                abort(401, 'La sesión ya no es válida.');
            }

            return redirect()->route($login)->withErrors(['usuario' => 'Tu sesión terminó. Inicia sesión nuevamente.']);
        }

        if ($user) {
            $request->session()->put('auth_session_version', $user->session_version);
        }

        if ($user?->privacidad_pendiente && ! $request->routeIs('privacidad.*', 'trabajadores.logout', 'clientes.logout', 'trabajadores.login.store', 'clientes.login.store')
            && $request->is('dashboard', 'gestion/*', 'admin/*', 'api/*', 'clientes/*')) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['message' => 'Debes leer y aceptar personalmente el aviso de privacidad antes de utilizar el sistema.'], 403)->header('Cache-Control', 'private, no-store');
            }

            return redirect()->route('privacidad.aceptar');
        }

        $response = $next($request);

        if ($user || $request->is('clientes/*', 'trabajadores/*', 'admin/*', 'login', 'dashboard')) {
            $response->headers->set('Cache-Control', 'no-store, private');
            $response->headers->set('Referrer-Policy', 'no-referrer');
        }

        return $response;
    }
}
