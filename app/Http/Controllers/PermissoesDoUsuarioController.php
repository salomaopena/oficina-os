<?php

namespace App\Http\Controllers;

use App\Auditoria\Trilha;
use App\Enums\CodigoPerfil;
use App\Enums\Permissao;
use App\Http\Requests\PermissoesDoUsuarioRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PermissoesDoUsuarioController extends Controller
{
    public function edit(User $usuario): View
    {
        return view('usuarios.permissoes', [
            'usuario' => $usuario->load('perfis'),
            'grupos' => Permissao::porGrupo(),
            'padrao' => collect($usuario->permissoesDoPerfil())->pluck('value'),
            'ajustes' => $usuario->ajustesDePermissao()->pluck('concedida', 'permissao'),
            'ehAdmin' => $usuario->temPerfil(CodigoPerfil::Admin),
        ]);
    }

    public function update(PermissoesDoUsuarioRequest $request, User $usuario): RedirectResponse
    {
        if ($usuario->temPerfil(CodigoPerfil::Admin)) {
            return back()->with('erro', 'O administrador tem todos os privilégios e ninguém os retira.');
        }

        $marcadas = collect($request->validated('permissoes'));
        $padrao = collect($usuario->permissoesDoPerfil())->pluck('value');

        // Guarda só o que difere do perfil: dado a mais (1) ou retirado (0).
        $ajustes = collect(Permissao::cases())
            ->mapWithKeys(fn (Permissao $p) => [$p->value => $marcadas->contains($p->value)])
            ->reject(fn (bool $marcada, string $codigo) => $marcada === $padrao->contains($codigo));

        $antes = $usuario->ajustesDePermissao()->pluck('concedida', 'permissao');

        $usuario->ajustesDePermissao()->delete();
        $usuario->ajustesDePermissao()->createMany(
            $ajustes->map(fn (bool $concedida, string $codigo) => ['permissao' => $codigo, 'concedida' => $concedida])->values()->all()
        );

        $this->registrarNaTrilha($usuario, $antes, $ajustes);

        return redirect()->route('usuarios.permissoes.edit', $usuario)->with('sucesso', 'Privilégios atualizados.');
    }

    /**
     * Apagar e recriar em bloco NÃO dispara os eventos do modelo, então a trilha é escrita aqui,
     * à mão. Grava só o que mudou, e com a palavra (concedida, retirada, padrão), não com 1 ou 0.
     */
    private function registrarNaTrilha(User $usuario, Collection $antes, Collection $depois): void
    {
        $nome = fn ($valor) => match ($valor) {
            true => 'concedida',
            false => 'retirada',
            default => 'padrão',
        };

        $mudancas = $antes->keys()->merge($depois->keys())->unique()
            ->filter(fn (string $codigo) => $antes->get($codigo) !== $depois->get($codigo))
            ->mapWithKeys(fn (string $codigo) => [$codigo => [$nome($antes->get($codigo)), $nome($depois->get($codigo))]])
            ->all();

        if ($mudancas !== []) {
            Trilha::registrar('alterado', 'privilegios', $usuario->id, $mudancas);
        }
    }

    /** Volta ao que o perfil dá, sem ajuste nenhum. */
    public function destroy(User $usuario): RedirectResponse
    {
        $antes = $usuario->ajustesDePermissao()->pluck('concedida', 'permissao');
        $usuario->ajustesDePermissao()->delete();
        $this->registrarNaTrilha($usuario, $antes, collect());

        return redirect()->route('usuarios.permissoes.edit', $usuario)->with('sucesso', 'A pessoa voltou ao padrão do perfil.');
    }
}
