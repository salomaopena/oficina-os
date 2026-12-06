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
        // Quem executa tem de ser da equipe DESTA ordem: o responsável ou um dos de apoio.
        $ordem = $this->route('ordem');
        $equipe = $ordem->apoio()->pluck('mecanicos.id')->push($ordem->mecanico_id)->all();

        return [
            'mecanico_id' => ['nullable', 'integer', Rule::in($equipe)],
            'servico_id' => [
                'required', 'integer',
                Rule::exists('servicos', 'id')->where('ativo', true)->whereNull('deleted_at'),
            ],
            'quantidade' => ['required', 'integer', 'min:1', 'max:999'],
        ];
    }

    public function attributes(): array
    {
        return ['servico_id' => 'serviço ou peça', 'mecanico_id' => 'mecânico'];
    }
}
