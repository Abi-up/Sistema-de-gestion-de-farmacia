<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PrepararApartadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('apartados.preparar') ?? false;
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
            'observaciones' => ['nullable', 'string', 'max:500'],
        ];
    }
}
