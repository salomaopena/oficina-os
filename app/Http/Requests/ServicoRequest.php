<?php

namespace App\Http\Requests;

use App\Enums\TipoServico;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ServicoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('nome'))) {
            $this->merge(['nome' => Str::squish($this->input('nome'))]);
        }

        // O brasileiro digita "1.234,56"; o banco quer "1234.56".
        $preco = $this->input('preco');

        if (is_string($preco) && str_contains($preco, ',')) {
            $this->merge(['preco' => str_replace(['.', ','], ['', '.'], $preco)]);
        }

        // Serviço não tem estoque: o que vier é descartado.
        if ($this->input('tipo') === TipoServico::Servico->value) {
            $this->merge(['estoque' => null]);
        }

        $this->merge(['ativo' => $this->boolean('ativo')]);
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:100', Rule::unique('servicos', 'nome')->ignore($this->route('servico'))],
            'descricao' => ['nullable', 'string', 'max:1000'],
            'tipo' => ['required', Rule::enum(TipoServico::class)],
            // Dinheiro: no máximo 2 casas e cabendo em decimal(10,2)
            'preco' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            // Só o cadastro novo informa o estoque. Depois, mexe-se nele pela tela de Estoque,
            // que deixa um registro de cada mudança.
            'estoque' => $this->route('servico')
                ? ['nullable']
                : ['nullable', 'required_if:tipo,'.TipoServico::Peca->value, 'integer', 'min:0'],
            'ativo' => ['boolean'],
        ];
    }

    /** Peça que já foi lançada não pode virar serviço (e vice-versa): o estoque se perderia. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $servico = $this->route('servico');

                if ($servico && $this->input('tipo') !== $servico->tipo->value && $servico->itens()->exists()) {
                    $validator->errors()->add('tipo', 'Este item já está em ordens de serviço: o tipo não pode mudar.');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return ['descricao' => 'descrição', 'preco' => 'preço'];
    }

    public function messages(): array
    {
        return [
            'estoque.required_if' => 'Informe o estoque da peça.',
            'nome.unique' => 'Já existe um item com este nome (ele pode ter sido excluído).',
        ];
    }
}
