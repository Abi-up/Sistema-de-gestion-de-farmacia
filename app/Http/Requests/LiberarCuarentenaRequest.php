<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LiberarCuarentenaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('inventario.gestionar') ?? false;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return array_merge(config('auth.validation_messages', []), [
            'integridad_verificada.accepted' => 'Debes confirmar la verificación de integridad física del lote.',
            'condiciones_aceptacion.accepted' => 'Debes confirmar que el lote cumple las condiciones de aceptación.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'integridad_verificada' => ['required', 'accepted'],
            'condiciones_aceptacion' => ['required', 'accepted'],
            'observaciones' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }
}
