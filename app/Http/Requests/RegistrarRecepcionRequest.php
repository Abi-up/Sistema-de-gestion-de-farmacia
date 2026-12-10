<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegistrarRecepcionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('recepciones.confirmar') ?? false;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return array_merge(config('auth.validation_messages', []), [
            'partidas.*.numero_lote.required_unless' => 'El número de lote es obligatorio cuando la mercancía es aceptada.',
            'partidas.*.fecha_caducidad.required_unless' => 'La fecha de caducidad es obligatoria cuando la mercancía es aceptada.',
            'partidas.*.fecha_caducidad.after' => 'No se permite ingresar lotes caducados o que venzan hoy.',
            'partidas.*.fecha_fabricacion.before_or_equal' => 'La fecha de fabricación no puede ser posterior al día de hoy.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'estado' => ['nullable', 'string', 'in:RECIBIDO,CON_OBSERVACIONES,RECHAZADO'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
            'token_operacion' => ['nullable', 'string', 'max:64'],
            'partidas' => ['required', 'array', 'min:1'],
            'partidas.*.detalle_compra_id' => ['required', 'integer', 'exists:detalles_compra,id'],
            'partidas.*.cantidad_recibida' => ['required', 'integer', 'min:1', 'max:1000000'],
            'partidas.*.numero_lote' => ['required_unless:estado,RECHAZADO', 'nullable', 'string', 'max:50'],
            'partidas.*.fecha_caducidad' => ['required_unless:estado,RECHAZADO', 'nullable', 'date', 'after:today'],
            'partidas.*.fecha_fabricacion' => ['nullable', 'date', 'before_or_equal:today'],
            'partidas.*.observaciones' => ['nullable', 'string', 'max:500'],
        ];
    }
}
