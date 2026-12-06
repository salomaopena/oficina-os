<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Responde à caixa de pesquisa do cadastro de mecânico: só quem ainda não é mecânico. */
class BuscarUsuariosController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $dados = $request->validate(['termo' => ['required', 'string', 'min:2', 'max:60']]);

        $usuarios = User::busca($dados['termo'])
            ->whereDoesntHave('mecanico', fn (Builder $q) => $q->withTrashed())
            ->orderBy('name')
            ->limit(10)
            ->get();

        return response()->json($usuarios->map(fn (User $usuario) => [
            'id' => $usuario->id,
            'nome' => $usuario->name,
            'detalhe' => $usuario->email,
        ]));
    }
}
