<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CrearCompraRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('compras.gestionar') ?? false;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return array_merge(config('auth.validation_messages', []), [
            'partidas.*.medicamento_id.distinct' => 'No puedes repetir el mismo medicamento dentro de la misma orden de compra.',
            'proveedor_id.exists' => 'El proveedor seleccionado no existe o está inactivo.',
            'partidas.*.medicamento_id.exists' => 'Uno de los medicamentos seleccionados no existe o está inactivo.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'proveedor_id' => [
                'required',
                'integer',
                Rule::exists('proveedores', 'id')->where('activo', true),
            ],
            'fecha' => ['nullable', 'date'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
            'partidas' => ['required', 'array', 'min:1'],
            'partidas.*.medicamento_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('medicamentos', 'id')->where('activo', true),
            ],
            'partidas.*.cantidad_solicitada' => ['required', 'integer', 'min:1', 'max:1000000'],
            'partidas.*.precio_unitario' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'regex:/^\d+(\.\d{1,2})?$/'],
        ];
    }
}
