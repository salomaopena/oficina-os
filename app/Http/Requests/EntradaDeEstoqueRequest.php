<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EntradaDeEstoqueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Quem chega aqui já passou pelo middleware de administrador.
    }

    public function rules(): array
    {
        return [
            'quantidade' => ['required', 'integer', 'min:1', 'max:99999'],
            'observacao' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return ['observacao' => 'observação'];
    }
}
