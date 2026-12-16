<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EntregarApartadoRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (! $this->is('api/*') && is_numeric($this->input('porcentaje_impuesto'))) {
            $this->merge(['tasa_impuesto' => (float) $this->input('porcentaje_impuesto') / 100]);
        }
    }

    public function authorize(): bool
    {
        return ($this->user()?->hasPermission('apartados.entregar') ?? false)
            && ($this->user()?->hasPermission('ventas.registrar') ?? false);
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
        return [
            'lotes' => ['required', 'array', 'min:1', 'max:100'],
            'lotes.*' => ['required', 'integer', 'exists:lotes,id'],
            'receta_ids' => ['nullable', 'array'],
            'receta_ids.*' => ['integer', 'exists:recetas,id'],
            'descuento_global' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'tasa_impuesto' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'porcentaje_impuesto' => ['nullable', 'numeric', 'between:0,100'],
            'nueva_receta_folio' => ['prohibited'],
            'nueva_receta_medico' => ['prohibited'],
            'nueva_receta_cedula' => ['prohibited'],
            'nueva_receta_fecha' => ['prohibited'],
        ];
    }
}
