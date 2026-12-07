<?php

namespace App\Http\Requests;

use App\Models\Agendamento;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Throwable;

class AgendamentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Agendamento::class);
    }

    public function rules(): array
    {
        return [
            'cliente_id' => ['required', 'integer', Rule::exists('clientes', 'id')->whereNull('deleted_at')],
            'veiculo_id' => [
                'required', 'integer',
                Rule::exists('veiculos', 'id')
                    ->where('cliente_id', $this->integer('cliente_id'))
                    ->where('ativo', true)
                    ->whereNull('deleted_at'),
            ],
            'dia' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'hora' => ['required', 'date_format:H:i'],
            'motivo' => ['required', 'string', 'max:200'],
        ];
    }

    /** Dia e hora viram um instante só; quem decide se o horário existe é a Agenda. */
    public function inicio(): CarbonImmutable
    {
        try {
            return CarbonImmutable::createFromFormat('Y-m-d H:i', $this->validated('dia').' '.$this->validated('hora'));
        } catch (Throwable) {
            return CarbonImmutable::now()->subDay();
        }
    }

    public function attributes(): array
    {
        return [
            'cliente_id' => 'cliente',
            'veiculo_id' => 'veículo',
            'dia' => 'dia',
            'hora' => 'horário',
            'motivo' => 'motivo',
        ];
    }

    public function messages(): array
    {
        return [
            'dia.after_or_equal' => 'Escolha hoje ou um dia futuro.',
            'dia.date_format' => 'Escolha o dia no calendário.',
            'hora.date_format' => 'Escolha um horário da lista.',
        ];
    }
}
