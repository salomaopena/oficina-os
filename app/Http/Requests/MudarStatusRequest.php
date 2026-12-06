<?php

namespace App\Http\Requests;

use App\Enums\StatusOs;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MudarStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('mudarStatus', $this->route('ordem'));
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(StatusOs::class)],
            'observacao' => ['nullable', 'required_if:status,'.StatusOs::Cancelada->value, 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return ['observacao' => 'observação'];
    }

    public function messages(): array
    {
        return ['observacao.required_if' => 'Explique o motivo do cancelamento.'];
    }
}
