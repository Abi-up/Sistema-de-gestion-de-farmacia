<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProcesarDevolucionRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (! $this->is('api/*') && is_array($this->input('partidas'))) {
            $this->merge(['partidas' => array_filter($this->input('partidas'), fn (mixed $row): bool => ! is_array($row) || (string) ($row['cantidad'] ?? '') !== '0')]);
        }
    }

    public function authorize(): bool
    {
        return $this->user()?->hasPermission('devoluciones.gestionar') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'token_operacion' => [$this->is('api/*') ? 'nullable' : 'required', 'uuid'],
            'motivo' => ['required', 'string', 'max:500'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
            'estado' => ['nullable', 'string', 'in:PROCESADA'],
            'partidas' => ['required', 'array', 'min:1', 'max:100'],
            'partidas.*.venta_lote_id' => ['required', 'integer', 'distinct', 'exists:ventas_lotes,id'],
            'partidas.*.cantidad' => ['required', 'integer', 'min:1'],
            'partidas.*.destino_producto' => ['required', 'string', 'in:REINGRESADO_INVENTARIO,MERMA_DESTRUIDO'],
            'partidas.*.motivo' => ['nullable', 'string', 'max:255'],
        ];
    }
}
