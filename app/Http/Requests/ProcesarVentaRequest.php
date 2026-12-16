<?php

namespace App\Http\Requests;

use App\Models\Medicamento;
use Illuminate\Foundation\Http\FormRequest;

class ProcesarVentaRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (! $this->is('api/*') && is_numeric($this->input('porcentaje_impuesto'))) {
            $this->merge(['tasa_impuesto' => (float) $this->input('porcentaje_impuesto') / 100]);
        }
    }

    public function authorize(): bool
    {
        return $this->user()?->hasPermission('ventas.registrar') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'token_operacion' => [$this->is('api/*') ? 'nullable' : 'required', 'uuid'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.medicamento_id' => ['required', 'integer', 'distinct', 'exists:medicamentos,id'],
            'items.*.firma_medicamento' => ['bail', $this->is('api/*') ? 'nullable' : 'required', 'string', 'size:64', function (string $attribute, mixed $value, \Closure $fail): void {
                $index = explode('.', $attribute)[1];
                $id = $this->input('items.'.$index.'.medicamento_id');
                if (! is_numeric($id) || ! hash_equals(Medicamento::firmaCarrito((int) $id, $this->user()->id, 'venta'), (string) $value)) {
                    $fail('El medicamento del carrito cambió. Elimínalo y agrégalo nuevamente mediante el buscador.');
                }
            }],
            'items.*.lote_id' => ['required', 'integer', 'exists:lotes,id'],
            'items.*.cantidad' => ['required', 'integer', 'min:1', 'max:1000000'],
            'items.*.precio_unitario' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'items.*.descuento' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'receta_ids' => ['nullable', 'array', 'max:100'],
            'receta_ids.*' => ['integer', 'distinct', 'exists:recetas,id'],
            'descuento_global' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'tasa_impuesto' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'porcentaje_impuesto' => ['nullable', 'numeric', 'between:0,100'],
        ];
    }
}
