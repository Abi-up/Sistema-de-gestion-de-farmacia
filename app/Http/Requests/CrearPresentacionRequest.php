<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CrearPresentacionRequest extends FormRequest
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
        return [
            'nombre' => ['required', 'string', 'max:100', 'unique:presentaciones,nombre'],
            'descripcion' => ['nullable', 'string', 'max:5000'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }
}
