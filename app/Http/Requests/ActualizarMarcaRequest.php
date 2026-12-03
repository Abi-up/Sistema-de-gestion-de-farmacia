<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActualizarMarcaRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('nombre'))) {
            $this->merge(['nombre' => trim($this->input('nombre'))]);
        }
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return config('auth.validation_messages');
    }

    public function authorize(): bool
    {
        return $this->user()?->hasPermission('catalogos.gestionar') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $marcaId = $this->route('marca');

        return [
            'nombre' => [
                'sometimes',
                'required',
                'string',
                'max:100',
                Rule::unique('marcas', 'nombre')->ignore($marcaId),
            ],
            'activo' => ['sometimes', 'boolean'],
        ];
    }
}
