<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class CancelarApartadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user || $user->estado !== 'ACTIVO') {
            return false;
        }

        if ($user->tipo_cuenta === User::CLIENTE) {
            return true;
        }

        return $user->hasPermission('apartados.gestionar');
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return config('auth.validation_messages', []);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $esTrabajador = $this->user()?->tipo_cuenta === User::TRABAJADOR;

        return [
            'motivo' => $esTrabajador
                ? ['required', 'string', 'min:5', 'max:500']
                : ['nullable', 'string', 'max:500'],
        ];
    }
}
