<?php

namespace App\Http\Requests;

use App\Models\Cliente;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ClienteRequest extends FormRequest
{
    public function authorize(): bool
    {
        $cliente = $this->route('cliente');

        return $cliente
            ? $this->user()->can('update', $cliente)
            : $this->user()->can('create', Cliente::class);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => Str::squish($this->input('name'))]);
        }

        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }

        if (is_string($this->input('documento'))) {
            $this->merge(['documento' => $this->formatarDocumento($this->input('documento'))]);
        }
    }

    public function rules(): array
    {
        $cliente = $this->route('cliente');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($cliente?->user_id)],
            'telefone' => ['required', 'string', 'max:20'],
            'endereco' => ['nullable', 'string', 'max:255'],
            'documento' => [
                'nullable', 'string',
                // CPF (000.000.000-00) ou CNPJ (00.000.000/0000-00)
                'regex:/^(\d{3}\.\d{3}\.\d{3}-\d{2}|\d{2}\.\d{3}\.\d{3}\/\d{4}-\d{2})$/',
                Rule::unique('clientes', 'documento')->ignore($cliente),
            ],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nome', 'email' => 'e-mail', 'endereco' => 'endereço', 'documento' => 'CPF/CNPJ'];
    }

    public function messages(): array
    {
        return [
            'documento.regex' => 'Informe um CPF (11 dígitos) ou um CNPJ (14 dígitos).',
        ];
    }

    /** Aceita com ou sem pontuação e grava sempre do mesmo jeito. */
    private function formatarDocumento(string $valor): string
    {
        $numeros = preg_replace('/\D/', '', $valor);

        return match (strlen($numeros)) {
            11 => preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $numeros),
            14 => preg_replace('/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/', '$1.$2.$3/$4-$5', $numeros),
            default => trim($valor), // a validação vai recusar
        };
    }
}
