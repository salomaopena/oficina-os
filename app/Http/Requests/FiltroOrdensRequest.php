<?php

namespace App\Http\Requests;

use App\Enums\StatusOs;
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
            'mecanico_id' => ['nullable', 'integer'],
            'de' => ['nullable', 'date'],
            'ate' => ['nullable', 'date', Rule::when($this->filled('de'), 'after_or_equal:de')],
        ];
    }

    public function attributes(): array
    {
        return ['de' => 'data inicial', 'ate' => 'data final'];
    }
}
