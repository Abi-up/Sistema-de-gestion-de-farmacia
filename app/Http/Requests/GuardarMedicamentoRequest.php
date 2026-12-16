<?php

namespace App\Http\Requests;

use App\Models\Medicamento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarMedicamentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('catalogos.gestionar') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $medication = $this->route('medicamento');
        $medication = $medication instanceof Medicamento ? $medication : null;
        $identity = Rule::unique('medicamentos', 'nombre')->ignore($medication?->id);
        foreach (['principio_activo', 'formula', 'categoria_id', 'marca_id', 'laboratorio_id', 'presentacion_id'] as $field) {
            $value = $this->input($field);
            $identity->where($field, is_scalar($value) ? $value : null);
        }
        $rules = [
            'nombre' => ['bail', 'required', 'string', 'max:150', $identity],
            'principio_activo' => ['nullable', 'string', 'max:150'],
            'formula' => ['nullable', 'string', 'max:5000'],
            'descripcion' => ['nullable', 'string', 'max:5000'],
            'codigo_barras' => ['nullable', 'string', 'max:50', Rule::unique('medicamentos', 'codigo_barras')->ignore($medication?->id)],
            'precio_venta' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'requiere_receta' => ['required', 'boolean'],
            'activo' => ['required', 'boolean'],
            'cantidad_disponible' => ['prohibited'], 'stock' => ['prohibited'],
            'precio_compra' => ['prohibited'],
        ];
        foreach (['categoria_id' => 'categorias', 'marca_id' => 'marcas', 'laboratorio_id' => 'laboratorios', 'presentacion_id' => 'presentaciones'] as $column => $table) {
            $exists = Rule::exists($table, 'id');
            if (! $medication || (int) $this->input($column) !== (int) $medication->{$column}) {
                $exists->where('activo', true);
            }
            $rules[$column] = ['required', 'integer', $exists];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [...config('auth.validation_messages'), 'decimal' => 'El precio de venta admite como máximo dos decimales.',
            'nombre.unique' => 'Ya existe un medicamento con este nombre, composición y catálogos. Utiliza su registro para gestionar los lotes o editarlo.'];
    }
}
