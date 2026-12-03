<?php

namespace App\Services;

use App\Models\RecuperacionContrasena;
use App\Models\User;
use Illuminate\Auth\Passwords\TokenRepositoryInterface;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PasswordTokenRepository implements TokenRepositoryInterface
{
    public function __construct(protected int $expireMinutes = 60, protected int $throttleSeconds = 60) {}

    public function create(CanResetPassword $user): string
    {
        return DB::transaction(function () use ($user): string {
            User::whereKey($user->getAuthIdentifier())->lockForUpdate()->firstOrFail();
            RecuperacionContrasena::where('usuario_id', $user->getAuthIdentifier())
                ->where('estado', 'PENDIENTE')->update(['estado' => 'EXPIRADO', 'fecha_expiracion' => now()]);
            $token = Str::random(64);

            RecuperacionContrasena::create([
                'usuario_id' => $user->getAuthIdentifier(),
                'token_hash' => Hash::make($token),
                'fecha_solicitud' => now(),
                'fecha_expiracion' => now()->addMinutes($this->expireMinutes),
                'estado' => 'PENDIENTE',
            ]);

            return $token;
        });
    }

    public function exists(CanResetPassword $user, #[\SensitiveParameter] mixed $token): bool
    {
        $record = RecuperacionContrasena::where('usuario_id', $user->getAuthIdentifier())
            ->where('estado', 'PENDIENTE')->where('fecha_expiracion', '>', now())
            ->latest('id')->first();

        return $record !== null && Hash::check((string) $token, $record->token_hash);
    }

    public function recentlyCreatedToken(CanResetPassword $user): bool
    {
        return RecuperacionContrasena::where('usuario_id', $user->getAuthIdentifier())
            ->where('estado', 'PENDIENTE')->where('fecha_expiracion', '>', now())
            ->where('fecha_solicitud', '>', now()->subSeconds($this->throttleSeconds))->exists();
    }

    public function delete(CanResetPassword $user): void
    {
        RecuperacionContrasena::where('usuario_id', $user->getAuthIdentifier())
            ->where('estado', 'PENDIENTE')->update(['estado' => 'USADO', 'fecha_uso' => now()]);
    }

    public function deleteExpired(): void
    {
        RecuperacionContrasena::where('estado', 'PENDIENTE')->where('fecha_expiracion', '<=', now())
            ->update(['estado' => 'EXPIRADO']);
    }
}
