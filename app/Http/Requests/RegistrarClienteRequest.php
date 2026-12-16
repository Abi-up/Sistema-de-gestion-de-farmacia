<?php

namespace App\Http\Requests;

use App\Services\PrivacidadService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegistrarClienteRequest extends FormRequest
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
        return true;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [...config('auth.validation_messages'), ...app(PrivacidadService::class)->mensajes()];
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...app(PrivacidadService::class)->reglas(),
            'usuario' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[A-Za-z0-9_.-]+$/', 'unique:usuarios,usuario'],
            'nombre' => ['required', 'string', 'max:100'],
            'apellidos' => ['required', 'string', 'max:100'],
            'correo' => ['required', 'email', 'max:150', 'unique:usuarios,correo'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'confirmed', 'max:255', Password::min(12)->letters()->mixedCase()->numbers()],
            'roles' => ['prohibited'],
            'rol_id' => ['prohibited'],
            'permisos' => ['prohibited'],
            'tipo_cuenta' => ['prohibited'],
            'estado' => ['prohibited'],
            'session_version' => ['prohibited'], 'privacidad_pendiente' => ['prohibited'],
            'contrasena_hash' => ['prohibited'],
        ];
    }
}
