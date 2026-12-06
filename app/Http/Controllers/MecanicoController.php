<?php

namespace App\Http\Controllers;

use App\Enums\CodigoPerfil;
use App\Http\Requests\MecanicoRequest;
use App\Models\Especialidade;
use App\Models\Habilidade;
use App\Models\Mecanico;
use App\Models\OrdemServico;
use App\Models\Perfil;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MecanicoController extends Controller
{
    public function index(): View
    {
        $mecanicos = Mecanico::with(['user', 'especialidade', 'habilidades'])
            ->orderBy(User::select('name')->whereColumn('users.id', 'mecanicos.user_id'))
            ->paginate(10);

        return view('mecanicos.index', compact('mecanicos'));
    }

    public function create(): View
    {
        return view('mecanicos.create', [
            ...$this->dadosDoFormulario(new Mecanico),
            // Depois de um erro, a caixa de pesquisa volta a mostrar a pessoa escolhida.
            'usuario' => User::find(old('user_id')),
        ]);
    }

    public function store(MecanicoRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $mecanico = Mecanico::create($request->safe()->except('habilidades'));

            // sync() deixa a tabela do meio exatamente igual a esta lista.
            $mecanico->habilidades()->sync($request->validated('habilidades', []));

            $this->darPerfilDeMecanico($mecanico->user);
        });

        return redirect()->route('mecanicos.index')->with('sucesso', 'Mecânico cadastrado.');
    }

    public function edit(Mecanico $mecanico): View
    {
        $mecanico->load(['user', 'habilidades']);

        return view('mecanicos.edit', $this->dadosDoFormulario($mecanico));
    }

    public function update(MecanicoRequest $request, Mecanico $mecanico): RedirectResponse
    {
        DB::transaction(function () use ($request, $mecanico) {
            $mecanico->update($request->safe()->except('habilidades'));

            // Nenhuma caixa marcada = campo ausente = lista vazia.
            $mecanico->habilidades()->sync($request->validated('habilidades', []));
        });

        return redirect()->route('mecanicos.index')->with('sucesso', 'Mecânico atualizado.');
    }

    public function destroy(Mecanico $mecanico): RedirectResponse
    {
        // Responsável ou apoio: em qualquer papel, ordem aberta segura o mecânico.
        if (OrdemServico::doMecanico($mecanico->id)->abertas()->exists()) {
            return back()->with('erro', 'Este mecânico tem ordens em aberto.');
        }

        DB::transaction(function () use ($mecanico) {
            $mecanico->user->perfis()->detach(
                Perfil::where('codigo', CodigoPerfil::Mecanico)->value('id')
            );

            $mecanico->delete();
        });

        return redirect()->route('mecanicos.index')->with('sucesso', 'Mecânico excluído.');
    }

    private function darPerfilDeMecanico(User $user): void
    {
        $id = Perfil::where('codigo', CodigoPerfil::Mecanico)->value('id');

        $user->perfis()->syncWithoutDetaching([$id => ['inicio' => today(), 'fim' => null]]);
    }

    private function dadosDoFormulario(Mecanico $mecanico): array
    {
        return [
            'mecanico' => $mecanico,
            'especialidades' => Especialidade::orderBy('nome')->pluck('nome', 'id'),
            'habilidades' => Habilidade::orderBy('nome')->get(),
        ];
    }
}
