<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegistrarAjusteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('inventario.gestionar') ?? false;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return array_merge(config('auth.validation_messages', []), [
            'motivo.min' => 'La justificación del ajuste debe tener al menos :min caracteres.',
            'detalle_recepcion_id.prohibited' => 'Los ajustes manuales no deben utilizarse para registrar o corregir recepciones de compra.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'lote_id' => ['required', 'integer', 'exists:lotes,id'],
            'tipo_ajuste' => ['required', 'string', 'in:ENTRADA,SALIDA'],
            'cantidad' => ['required', 'integer', 'min:1', 'max:1000000'],
            'motivo' => ['required', 'string', 'min:5', 'max:500'],
            'detalle_recepcion_id' => ['prohibited'],
        ];
    }
}
