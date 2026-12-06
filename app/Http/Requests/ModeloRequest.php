<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ModeloRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('nome'))) {
            $this->merge(['nome' => Str::squish($this->input('nome'))]);
        }
    }

    public function rules(): array
    {
        return [
            'marca_id' => [
                'required', 'integer',
                // A marca precisa existir e não pode estar excluída.
                Rule::exists('marcas', 'id')->whereNull('deleted_at'),
            ],
            'nome' => [
                'required', 'string', 'max:50',
                // Único DENTRO da marca: duas marcas podem ter um modelo com o mesmo nome.
                Rule::unique('modelos', 'nome')
                    ->where('marca_id', $this->integer('marca_id'))
                    ->ignore($this->route('modelo')),
            ],
        ];
    }

    public function attributes(): array
    {
        return ['marca_id' => 'marca'];
    }

    public function messages(): array
    {
        return [
            'nome.unique' => 'Esta marca já tem um modelo com este nome (ele pode ter sido excluído).',
        ];
    }
}
