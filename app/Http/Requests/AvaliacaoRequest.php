<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AvaliacaoRequest extends FormRequest
{
    /** Quem chega aqui já passou pela assinatura do link (middleware "signed"). */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nota' => ['required', 'integer', 'between:1,5'],
            'comentario' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'nota.required' => 'Escolha de 1 a 5 estrelas.',
            'nota.between' => 'Escolha de 1 a 5 estrelas.',
            'nota.integer' => 'Escolha de 1 a 5 estrelas.',
        ];
    }
}
