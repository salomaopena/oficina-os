<?php

namespace App\Http\Requests;

use App\Models\OrdemServico;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrdemServicoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ordem = $this->route('ordem');

        return $ordem
            ? $this->user()->can('update', $ordem)
            : $this->user()->can('create', OrdemServico::class);
    }

    public function rules(): array
    {
        // Na edição só mudam a equipe de mecânicos e o relato.
        $regras = [
            'mecanico_id' => ['required', 'integer', Rule::exists('mecanicos', 'id')->whereNull('deleted_at')],
            // Quem trabalha junto: sem repetir ninguém, e sem repetir o responsável.
            'apoio' => ['nullable', 'array', 'max:4'],
            'apoio.*' => [
                'integer', 'distinct', 'different:mecanico_id',
                Rule::exists('mecanicos', 'id')->whereNull('deleted_at'),
            ],
            'observacoes' => ['nullable', 'string', 'max:2000'],
        ];

        if ($this->route('ordem')) {
            return $regras;
        }

        return [
            'cliente_id' => ['required', 'integer', Rule::exists('clientes', 'id')->whereNull('deleted_at')],
            'veiculo_id' => [
                'required', 'integer',
                // O carro tem de ser DESTE cliente, estar ativo e não estar na lixeira.
                Rule::exists('veiculos', 'id')
                    ->where('cliente_id', $this->integer('cliente_id'))
                    ->where('ativo', true)
                    ->whereNull('deleted_at'),
            ],
            'data_entrada' => ['required', 'date', 'before_or_equal:today'],
            // O horário marcado de onde a ordem nasceu (código cifrado). Não é coluna da ordem.
            'agendamento' => ['nullable', 'string', 'max:64'],
            ...$regras,
        ];
    }

    public function attributes(): array
    {
        return [
            'cliente_id' => 'cliente',
            'veiculo_id' => 'veículo',
            'mecanico_id' => 'mecânico',
            'apoio' => 'mecânicos de apoio',
            'apoio.*' => 'mecânico de apoio',
            'data_entrada' => 'data de entrada',
            'observacoes' => 'relato',
        ];
    }

    public function messages(): array
    {
        return [
            'data_entrada.before_or_equal' => 'A data de entrada não pode ser no futuro.',
            'apoio.*.different' => 'O mecânico responsável não precisa ser marcado também como apoio.',
            'apoio.max' => 'Escolha no máximo :max mecânicos de apoio.',
        ];
    }
}
