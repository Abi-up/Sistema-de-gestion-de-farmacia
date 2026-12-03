<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class ContrasenaController extends Controller
{
    public function request(Request $request): View
    {
        return view('auth.forgot-password', ['portal' => $this->portal($request)]);
    }

    public function email(Request $request): RedirectResponse
    {
        $data = $request->validate(['correo' => ['required', 'email', 'max:150']], config('auth.validation_messages'));
        try {
            Password::broker('users')->sendResetLink([
                'correo' => Str::lower(trim($data['correo'])), 'tipo_cuenta' => $this->portal($request), 'estado' => 'ACTIVO',
            ]);
        } catch (TransportExceptionInterface) {
            Log::warning('No fue posible entregar un correo de recuperación. Revisa el transporte SMTP.');
        }

        return back()->with('status', 'Si existe una cuenta activa para este portal, recibirás un enlace para restablecer tu contraseña.');
    }

    public function form(Request $request, string $token): View
    {
        return view('auth.reset-password', ['portal' => $this->portal($request), 'token' => $token, 'correo' => $request->query('correo', '')]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'correo' => ['required', 'email', 'max:150'], 'token' => ['required', 'string', 'max:255'],
            'password' => ['required', 'confirmed', 'max:255', PasswordRule::min(12)->letters()->mixedCase()->numbers()],
        ], config('auth.validation_messages'));
        $portal = $this->portal($request);
        $data['correo'] = Str::lower(trim($data['correo']));

        $status = DB::transaction(function () use ($data, $portal): string {
            User::where('correo', $data['correo'])->where('tipo_cuenta', $portal)->lockForUpdate()->first();

            return Password::broker('users')->reset([
                ...$data, 'tipo_cuenta' => $portal, 'estado' => 'ACTIVO',
            ], function (User $user, string $password): void {
                $user->forceFill([
                    'contrasena_hash' => $password, 'remember_token' => Str::random(60),
                    'session_version' => $user->session_version + 1,
                ])->save();
                event(new PasswordReset($user));
            });
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['correo' => 'El enlace no es válido o ya venció. Solicita uno nuevo.']);
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($portal === User::CLIENTE ? 'clientes.login' : 'login')->with('status', 'Contraseña actualizada. Ya puedes iniciar sesión.');
    }

    private function portal(Request $request): string
    {
        return $request->route('portal_type') === User::CLIENTE ? User::CLIENTE : User::TRABAJADOR;
    }
}
