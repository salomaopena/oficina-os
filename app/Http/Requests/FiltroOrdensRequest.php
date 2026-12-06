<?php

namespace App\Http\Requests;

use App\Enums\StatusOs;
use App\Models\Mecanico;
use App\Models\OrdemServico;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Os filtros vêm do endereço (GET), que qualquer um pode editar: validamos também. */
class FiltroOrdensRequest extends FormRequest
{
    // Se o filtro for inválido, volta para a lista limpa.
    protected $redirectRoute = 'ordens.index';

    public function authorize(): bool
    {
        return $this->user()->can('viewAny', OrdemServico::class);
    }

    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(StatusOs::class)],
            'busca' => ['nullable', 'string', 'max:100'],
            // Chega o código cifrado do mecânico, nunca o número.
            'mecanico_id' => ['nullable', 'string', 'max:30'],
            'de' => ['nullable', 'date'],
            'ate' => ['nullable', 'date', Rule::when($this->filled('de'), 'after_or_equal:de')],
        ];
    }

    /** Os filtros validados, com o código do mecânico já trocado pelo número. */
    public function filtros(): array
    {
        $filtros = $this->validated();

        if (isset($filtros['mecanico_id'])) {
            $filtros['mecanico_id'] = Mecanico::numeroDoCodigo($filtros['mecanico_id']);
        }

        return $filtros;
    }

    public function attributes(): array
    {
        return ['de' => 'data inicial', 'ate' => 'data final'];
    }
}
