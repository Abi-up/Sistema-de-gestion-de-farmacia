<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CrearProveedorRequest extends FormRequest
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
        return $this->user()?->hasPermission('proveedores.gestionar') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:150', Rule::unique('proveedores', 'nombre')->where('rfc', is_scalar($this->input('rfc')) ? $this->input('rfc') : null)->where('correo', is_scalar($this->input('correo')) ? $this->input('correo') : null)],
            'rfc' => ['nullable', 'string', 'max:13', 'unique:proveedores,rfc'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'correo' => ['nullable', 'string', 'email', 'max:100'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }
}
