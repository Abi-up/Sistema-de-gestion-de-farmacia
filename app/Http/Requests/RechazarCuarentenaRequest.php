<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RechazarCuarentenaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('inventario.gestionar') ?? false;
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
            'motivo' => ['required', 'string', 'min:5', 'max:500'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
