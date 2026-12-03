<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActualizarPerfilRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $email = $this->input('correo');

        if (is_string($email)) {
            $this->merge(['correo' => mb_strtolower(trim($email))]);
        }
    }

    public function authorize(): bool { return $this->user()?->tipo_cuenta === User::CLIENTE; }

    /** @return array<string, string> */
    public function messages(): array
    {
        return config('auth.validation_messages');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:100'],
            'apellidos' => ['required', 'string', 'max:100'],
            'correo' => ['required', 'email', 'max:150', Rule::unique('usuarios', 'correo')->ignore($this->user()->id)],
            'telefono' => ['nullable', 'string', 'max:20'],
            'password_actual' => [Rule::requiredIf($this->input('correo') !== $this->user()->correo), 'nullable', 'current_password:web'],
            'tipo_cuenta' => ['prohibited'], 'roles' => ['prohibited'], 'estado' => ['prohibited'],
            'contrasena_hash' => ['prohibited'], 'session_version' => ['prohibited'],
        ];
    }
}
