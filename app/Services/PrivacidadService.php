<?php

namespace App\Services;

use App\Models\AceptacionPrivacidad;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PrivacidadService
{
    public function publicado(): bool
    {
        return config('privacidad.validado') && ! str_starts_with($this->version(), 'borrador')
            && collect(config('privacidad.legales'))->every(fn (array $campo): bool => filled($campo['valor']));
    }

    public function version(): string
    {
        return (string) config('privacidad.version');
    }

    public function huella(): string
    {
        $plantillas = [];
        foreach (['catalogo-publico/privacidad-integral', 'catalogo-publico/privacidad-simplificado', 'components/privacidad-aceptacion', 'components/privacidad-version'] as $plantilla) {
            $plantillas[$plantilla] = hash_file('sha256', resource_path('views/'.$plantilla.'.blade.php'));
        }

        return hash('sha256', json_encode(['contenido' => config('privacidad'), 'plantillas' => $plantillas], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    /** @return array<string, mixed> */
    public function reglas(string $campoAceptacion = 'acepta_privacidad'): array
    {
        return [
            $campoAceptacion => ['required', 'accepted', function (string $attribute, mixed $value, \Closure $fail): void {
                if (app()->environment('production') && ! $this->publicado()) {
                    $fail('El aviso definitivo aún no está disponible. El responsable debe completar y validar sus datos antes de habilitar registros en producción.');
                }
            }],
            'privacidad_version' => ['required', 'string', 'max:64', Rule::in([$this->version()])],
            'privacidad_huella' => ['required', 'string', 'size:64', Rule::in([$this->huella()])],
        ];
    }

    /** @return array<string, string> */
    public function mensajes(): array
    {
        return ['acepta_privacidad.required' => 'Debes leer y aceptar el aviso de privacidad para continuar.',
            'acepta_privacidad.accepted' => 'Debes marcar la casilla de aceptación del aviso de privacidad.',
            'aviso_entregado.required' => 'Confirma que presentaste el aviso al trabajador antes de darlo de alta.',
            'aviso_entregado.accepted' => 'Confirma la entrega del aviso; el trabajador lo aceptará personalmente al ingresar.',
            'privacidad_version.required' => 'Recarga el aviso antes de continuar.', 'privacidad_version.in' => 'El aviso cambió. Recarga la página, léelo y acepta la versión actual.',
            'privacidad_huella.required' => 'Recarga el aviso antes de continuar.', 'privacidad_huella.in' => 'El contenido del aviso cambió. Recarga la página y revísalo nuevamente.'];
    }

    public function aceptar(User $user, string $version, string $huella): AceptacionPrivacidad
    {
        validator(['acepta_privacidad' => true, 'privacidad_version' => $version, 'privacidad_huella' => $huella], $this->reglas(), $this->mensajes())->validate();

        $aceptacion = DB::transaction(function () use ($user, $version, $huella): AceptacionPrivacidad {
            $usuario = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $aceptacion = AceptacionPrivacidad::where('usuario_id', $usuario->id)->where('version', $version)->first();
            if ($aceptacion && ! hash_equals($aceptacion->huella_aviso, $huella)) {
                throw ValidationException::withMessages(['privacidad_version' => 'El contenido cambió sin una nueva versión. El responsable debe corregir la versión del aviso.']);
            }
            $aceptacion ??= AceptacionPrivacidad::create(['usuario_id' => $usuario->id, 'version' => $version, 'huella_aviso' => $huella, 'aceptado_en' => now()]);
            $usuario->forceFill(['privacidad_pendiente' => false])->save();

            return $aceptacion;
        });
        $user->refresh();

        return $aceptacion;
    }
}
