<?php

namespace App\Http\Controllers;

use App\Agenda\Agenda;
use App\Enums\StatusDoAgendamento;
use App\Models\Agendamento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Cancelar ou dar falta. O status "compareceu" não passa por aqui: é a abertura da ordem que o grava. */
class StatusDoAgendamentoController extends Controller
{
    public function __invoke(Request $request, Agendamento $agendamento, Agenda $agenda): RedirectResponse
    {
        Gate::authorize('encerrar', $agendamento);

        $dados = $request->validate([
            'status' => ['required', Rule::in([StatusDoAgendamento::Cancelado->value, StatusDoAgendamento::Faltou->value])],
        ]);

        $agenda->encerrar($agendamento, StatusDoAgendamento::from($dados['status']));

        return redirect()
            ->route('agenda.index', ['dia' => $agendamento->inicio->toDateString()])
            ->with('sucesso', 'Horário atualizado.');
    }
}
