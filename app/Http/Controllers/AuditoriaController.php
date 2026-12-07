<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Quem fez o quê, e quando. Só leitura: a trilha não tem tela de edição. */
class AuditoriaController extends Controller
{
    public function index(Request $request): View
    {
        $filtros = $request->validate([
            'entidade' => ['nullable', Rule::in(array_keys(Auditoria::ENTIDADES))],
            'evento' => ['nullable', Rule::in(array_keys(Auditoria::EVENTOS))],
            'registro' => ['nullable', 'integer', 'min:1'],
        ]);

        $linhas = Auditoria::query()
            ->with('usuario')
            ->when($filtros['entidade'] ?? null, fn ($q, $v) => $q->where('entidade', $v))
            ->when($filtros['evento'] ?? null, fn ($q, $v) => $q->where('evento', $v))
            ->when($filtros['registro'] ?? null, fn ($q, $v) => $q->where('registro_id', $v))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('auditoria.index', ['linhas' => $linhas, 'filtros' => $filtros]);
    }
}
