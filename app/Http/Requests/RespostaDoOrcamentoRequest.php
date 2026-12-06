<?php

namespace App\Http\Requests;

use App\Enums\DecisaoDoOrcamento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RespostaDoOrcamentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Quem responde não tem login: a autorização é a assinatura do link.
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('motivo'))) {
            $this->merge(['motivo' => Str::squish($this->input('motivo')) ?: null]);
        }
    }

    public function rules(): array
    {
        return [
            'decisao' => ['required', Rule::enum(DecisaoDoOrcamento::class)],
            'motivo' => ['nullable', 'string', 'max:255'],
        ];
    }
}
