<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/** O período do relatório vem do endereço. Sem nada preenchido: os últimos três meses. */
class RelatorioRequest extends FormRequest
{
    protected $redirectRoute = 'relatorios.index';

    public function authorize(): bool
    {
        return $this->user()->can('ver-faturamento');
    }

    public function rules(): array
    {
        return [
            'de' => ['nullable', 'date'],
            'ate' => ['nullable', 'date', Rule::when($this->filled('de'), 'after_or_equal:de')],
        ];
    }

    public function attributes(): array
    {
        return ['de' => 'data inicial', 'ate' => 'data final'];
    }

    public function inicio(): Carbon
    {
        return $this->date('de') ?? $this->fim()->startOfMonth()->subMonths(2);
    }

    public function fim(): Carbon
    {
        return $this->date('ate') ?? today();
    }
}
