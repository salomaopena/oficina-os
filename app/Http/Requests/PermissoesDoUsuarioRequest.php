<?php

namespace App\Http\Requests;

use App\Enums\Permissao;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PermissoesDoUsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Quem chega aqui já passou pelo middleware de administrador.
    }

    protected function prepareForValidation(): void
    {
        // Caixa desmarcada não envia nada: sem nenhuma marcada, o campo some.
        $this->merge(['permissoes' => $this->input('permissoes', [])]);
    }

    public function rules(): array
    {
        return [
            'permissoes' => ['array'],
            'permissoes.*' => ['distinct', Rule::enum(Permissao::class)],
        ];
    }
}
