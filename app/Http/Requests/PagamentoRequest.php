<?php

namespace App\Http\Requests;

use App\Enums\FormaPagamento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PagamentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('receber', $this->route('ordem'));
    }

    /** O brasileiro digita "1.234,56": convertemos antes de validar. */
    protected function prepareForValidation(): void
    {
        $valor = $this->input('valor');

        if (is_string($valor) && str_contains($valor, ',')) {
            $this->merge(['valor' => str_replace(['.', ','], ['', '.'], $valor)]);
        }
    }

    public function rules(): array
    {
        return [
            'valor' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999.99'],
            'forma' => ['required', Rule::enum(FormaPagamento::class)],
            'pago_em' => ['required', 'date', 'before_or_equal:today'],
            'observacao' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return ['pago_em' => 'data do pagamento', 'observacao' => 'observação'];
    }

    public function messages(): array
    {
        return ['pago_em.before_or_equal' => 'A data do pagamento não pode ser no futuro.'];
    }
}
