<?php

namespace App\Http\Controllers;

use App\Http\Requests\IniciarSesionRequest;
use App\Http\Requests\RegistrarClienteRequest;
use App\Models\User;
use App\Services\BitacoraService;
use App\Services\PrivacidadService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccesoController extends Controller
{
    public function login(Request $request): View
    {
        return view('auth.login', ['portal' => $this->portal($request)]);
    }

    public function authenticate(IniciarSesionRequest $request): RedirectResponse
    {
        $portal = $this->portal($request);
        $identifier = trim($request->string('usuario')->toString());
        $key = 'login:'.hash('sha256', $portal.'|'.$identifier.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['usuario' => 'Demasiados intentos. Intenta nuevamente en '.RateLimiter::availableIn($key).' segundos.']);
        }

        $credentials = [
            'usuario' => $identifier,
            'password' => $request->input('password'),
            'tipo_cuenta' => $portal,
            'estado' => 'ACTIVO',
        ];

        if (! Auth::guard('web')->attemptWhen($credentials, fn (User $user): bool => $user->usuario === $identifier, $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            app(BitacoraService::class)->registrar(null, 'SEGURIDAD', 'LOGIN_FALLIDO', 'Intento de acceso rechazado', [
                'resultado' => 'RECHAZADO', 'portal' => $portal, 'ip' => $request->ip(),
            ]);
            throw ValidationException::withMessages(['usuario' => 'No pudimos iniciar sesión con esas credenciales.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->forget('url.intended');
        $request->session()->put('auth_session_version', $request->user()->session_version);
        app(BitacoraService::class)->registrar($request->user(), 'SEGURIDAD', 'LOGIN', 'Inicio de sesión en el portal '.$portal);

        return redirect()->route($request->user()->privacidad_pendiente ? 'privacidad.aceptar' : ($portal === User::CLIENTE ? 'clientes.inicio' : 'dashboard'));
    }

    public function registration(): View
    {
        return view('auth.register', ['portal' => User::CLIENTE]);
    }

    public function register(RegistrarClienteRequest $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request): User {
            $user = new User($request->safe()->only(['nombre', 'apellidos', 'correo', 'telefono']));
            $user->forceFill([
                'usuario' => $request->input('usuario'),
                'contrasena_hash' => $request->input('password'),
                'tipo_cuenta' => User::CLIENTE,
                'estado' => 'ACTIVO',
            ])->save();
            app(PrivacidadService::class)->aceptar($user, $request->string('privacidad_version')->toString(), $request->string('privacidad_huella')->toString());

            return $user->refresh();
        });

        event(new Registered($user));
        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $request->session()->forget('url.intended');
        $request->session()->put('auth_session_version', $user->session_version);

        return redirect()->route('clientes.inicio');
    }

    public function logout(Request $request): RedirectResponse
    {
        $login = $request->user()->tipo_cuenta === User::CLIENTE ? 'clientes.login' : 'login';
        app(BitacoraService::class)->registrar($request->user(), 'SEGURIDAD', 'LOGOUT', 'Cierre de sesión');
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($login);
    }

    private function portal(Request $request): string
    {
        return $request->route('portal_type') === User::CLIENTE ? User::CLIENTE : User::TRABAJADOR;
    }
}
