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
            && ($this->user()?->hasPermission('ventas.gestionar') ?? false);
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
            'receta_ids' => ['nullable', 'array'],
            'receta_ids.*' => ['integer', 'exists:recetas,id'],
            'descuento_global' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'tasa_impuesto' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'porcentaje_impuesto' => ['nullable', 'numeric', 'between:0,100'],
            'nueva_receta_folio' => ['nullable', 'string', 'max:50'],
            'nueva_receta_medico' => ['required_with:nueva_receta_folio', 'nullable', 'string', 'max:150'],
            'nueva_receta_cedula' => ['required_with:nueva_receta_folio', 'nullable', 'string', 'max:50'],
            'nueva_receta_fecha' => ['required_with:nueva_receta_folio', 'nullable', 'date', 'before_or_equal:today'],
        ];
    }
}
