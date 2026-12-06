<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AjusteDeEstoqueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Quem chega aqui já passou pelo middleware de administrador.
    }

    public function rules(): array
    {
        return [
            // A contagem pode ser zero: a prateleira vazia também é uma contagem.
            'contado' => ['required', 'integer', 'min:0', 'max:99999'],
            // Mexer no estoque sem pedido nem compra exige explicar por quê.
            'motivo' => ['required', 'string', 'min:5', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return ['contado' => 'quantidade contada'];
    }
}
