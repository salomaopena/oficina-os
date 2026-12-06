<?php

namespace App\Http\Requests;

use App\Enums\Nivel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MecanicoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $regras = [
            'especialidade_id' => ['required', 'integer', 'exists:especialidades,id'],
            'nivel' => ['required', Rule::enum(Nivel::class)],
            'hora_inicio' => ['nullable', 'date_format:H:i', 'required_with:hora_fim'],
            'hora_fim' => ['nullable', 'date_format:H:i', 'required_with:hora_inicio', 'after:hora_inicio'],
            'habilidades' => ['array'],
            'habilidades.*' => ['integer', 'exists:habilidades,id'],
        ];

        // A pessoa só é escolhida na criação; depois não muda.
        if (! $this->route('mecanico')) {
            $regras['user_id'] = [
                'required', 'integer',
                Rule::exists('users', 'id')->whereNull('deleted_at'),
                Rule::unique('mecanicos', 'user_id'),
            ];
        }

        return $regras;
    }

    public function attributes(): array
    {
        return [
            'user_id' => 'usuário',
            'especialidade_id' => 'especialidade',
            'nivel' => 'nível',
            'hora_inicio' => 'início do expediente',
            'hora_fim' => 'fim do expediente',
        ];
    }

    public function messages(): array
    {
        return ['user_id.unique' => 'Esta pessoa já é mecânico (o cadastro pode ter sido excluído).'];
    }
}
