<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MarcaRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Quem pode chegar aqui já foi decidido pelo middleware da rota.
        return true;
    }

    /** Arruma os dados ANTES de validar: "  Fiat   " vira "Fiat". */
    protected function prepareForValidation(): void
    {
        // Só mexemos se vier um texto; o resto a validação recusa.
        if (is_string($this->input('nome'))) {
            $this->merge(['nome' => Str::squish($this->input('nome'))]);
        }
    }

    public function rules(): array
    {
        return [
            'nome' => [
                'required', 'string', 'min:2', 'max:50',
                Rule::unique('marcas', 'nome')->ignore($this->route('marca')),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.unique' => 'Já existe uma marca com este nome (ela pode ter sido excluída).',
        ];
    }
}
