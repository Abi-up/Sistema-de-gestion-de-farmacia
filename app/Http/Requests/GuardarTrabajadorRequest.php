<?php

namespace App\Http\Requests;

use App\Services\PrivacidadService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class GuardarTrabajadorRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $email = $this->input('correo');

        if (is_string($email)) {
            $this->merge(['correo' => mb_strtolower(trim($email))]);
        }
    }

    public function authorize(): bool
    {
        return ($this->user()?->hasRole('Administrador') ?? false)
            && $this->user()->hasPermission('trabajadores.gestionar');
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [...config('auth.validation_messages'), ...app(PrivacidadService::class)->mensajes()];
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $worker = $this->route('trabajador');

        return [
            ...($worker ? [] : app(PrivacidadService::class)->reglas('aviso_entregado')),
            'nombre' => ['required', 'string', 'max:100'],
            'apellidos' => ['required', 'string', 'max:100'],
            'correo' => ['required', 'email', 'max:150', Rule::unique('usuarios', 'correo')->ignore($worker?->id)],
            'usuario' => ['required', 'string', 'alpha_dash', 'max:50', Rule::unique('usuarios', 'usuario')->ignore($worker?->id)],
            'telefono' => ['nullable', 'string', 'max:20'],
            'password' => [$worker ? 'nullable' : 'required', 'confirmed', 'max:255', Password::min(12)->letters()->mixedCase()->numbers()],
            'estado' => ['required', Rule::in(['ACTIVO', 'INACTIVO'])],
            'roles' => ['required', 'array', 'min:1', 'max:1'],
            'roles.*' => ['required', 'integer', 'distinct', Rule::exists('roles', 'id')->where('activo', true)->whereIn('nombre', array_keys(config('rbac.roles')))],
            'tipo_cuenta' => ['prohibited'], 'permisos' => ['prohibited'],
            'contrasena_hash' => ['prohibited'], 'session_version' => ['prohibited'], 'privacidad_pendiente' => ['prohibited'],
        ];
    }
}
