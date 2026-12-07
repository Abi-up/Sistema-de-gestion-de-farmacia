<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActualizarProveedorRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['nombre', 'direccion', 'telefono'] as $field) {
            if (is_string($this->input($field))) {
                $trimmed = trim($this->input($field));
                $normalized[$field] = $trimmed === '' && $field !== 'nombre' ? null : $trimmed;
            }
        }

        if ($this->has('rfc') && is_string($this->input('rfc'))) {
            $rfc = strtoupper(trim($this->input('rfc')));
            $normalized['rfc'] = $rfc === '' ? null : $rfc;
        }

        if ($this->has('correo') && is_string($this->input('correo'))) {
            $correo = mb_strtolower(trim($this->input('correo')));
            $normalized['correo'] = $correo === '' ? null : $correo;
        }

        if ($normalized !== []) {
            $this->merge($normalized);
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
        $proveedorId = $this->route('proveedore') ?? $this->route('proveedor');
        $provider = \App\Models\Proveedor::find($proveedorId);
        $rfc = $this->input('rfc', $provider?->rfc);
        $email = $this->input('correo', $provider?->correo);

        return [
            'nombre' => ['sometimes', 'required', 'string', 'max:150', Rule::unique('proveedores', 'nombre')->where('rfc', is_scalar($rfc) ? $rfc : null)->where('correo', is_scalar($email) ? $email : null)->ignore($proveedorId)],
            'rfc' => [
                'nullable',
                'string',
                'max:13',
                Rule::unique('proveedores', 'rfc')->ignore($proveedorId),
            ],
            'direccion' => ['nullable', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'correo' => ['nullable', 'string', 'email', 'max:100'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }
}
