<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ItemOsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('gerenciarItens', $this->route('ordem'));
    }

    public function rules(): array
    {
        return [
            'servico_id' => [
                'required', 'integer',
                Rule::exists('servicos', 'id')->where('ativo', true)->whereNull('deleted_at'),
            ],
            'quantidade' => ['required', 'integer', 'min:1', 'max:999'],
        ];
    }

    public function attributes(): array
    {
        return ['servico_id' => 'serviço ou peça'];
    }
}
