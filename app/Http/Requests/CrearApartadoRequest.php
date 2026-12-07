<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class CrearApartadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null
            && $this->user()->tipo_cuenta === User::CLIENTE
            && $this->user()->estado === 'ACTIVO';
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return array_merge(config('auth.validation_messages', []), [
            'partidas.required' => 'Debes seleccionar al menos un medicamento para apartar.',
            'partidas.*.medicamento_id.distinct' => 'No puedes repetir el mismo medicamento dentro del mismo apartado.',
            'partidas.*.cantidad.min' => 'La cantidad solicitada debe ser al menos 1 unidad.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'observaciones' => ['nullable', 'string', 'max:500'],
            'token_operacion' => ['nullable', 'string', 'max:64'],
            'partidas' => ['required', 'array', 'min:1'],
            'partidas.*.medicamento_id' => ['required', 'integer', 'distinct', 'exists:medicamentos,id'],
            'partidas.*.cantidad' => ['required', 'integer', 'min:1', 'max:1000'],
        ];
    }
}
