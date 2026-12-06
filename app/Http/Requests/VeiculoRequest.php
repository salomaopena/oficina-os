<?php

namespace App\Http\Requests;

use App\Models\Veiculo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class VeiculoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $veiculo = $this->route('veiculo');

        return $veiculo
            ? $this->user()->can('update', $veiculo)
            : $this->user()->can('create', Veiculo::class);
    }

    protected function prepareForValidation(): void
    {
        // "abc-1d23" vira "ABC1D23"
        if (is_string($this->input('placa'))) {
            $this->merge(['placa' => Str::upper(preg_replace('/[^A-Za-z0-9]/', '', $this->input('placa')))]);
        }

        // Caixa de marcar desmarcada não é enviada: transformamos em false.
        $this->merge(['ativo' => $this->boolean('ativo')]);
    }

    public function rules(): array
    {
        return [
            'cliente_id' => ['required', 'integer', Rule::exists('clientes', 'id')->whereNull('deleted_at')],
            'marca_id' => ['required', 'integer', Rule::exists('marcas', 'id')->whereNull('deleted_at')],
            'modelo_id' => [
                'required', 'integer',
                // O modelo tem que ser da marca escolhida: nunca confie no select.
                Rule::exists('modelos', 'id')->where('marca_id', $this->integer('marca_id'))->whereNull('deleted_at'),
            ],
            'placa' => [
                'required', 'string',
                'regex:/^[A-Z]{3}[0-9][A-Z0-9][0-9]{2}$/', // antiga (ABC1234) ou Mercosul (ABC1D23)
                Rule::unique('veiculos', 'placa')->ignore($this->route('veiculo')),
            ],
            'ano' => ['nullable', 'integer', 'min:1950', 'max:'.(date('Y') + 1)],
            'km_atual' => ['required', 'integer', 'min:0', 'max:9999999'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'], // até 2 MB
            'ativo' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['cliente_id' => 'cliente', 'marca_id' => 'marca', 'modelo_id' => 'modelo', 'km_atual' => 'quilometragem'];
    }

    public function messages(): array
    {
        return [
            'placa.regex' => 'Informe a placa no formato ABC1234 ou ABC1D23.',
            'placa.unique' => 'Já existe um veículo com esta placa (ele pode ter sido excluído).',
        ];
    }
}
