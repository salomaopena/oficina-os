<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Responde à caixa de pesquisa: no máximo 10 clientes, e só o necessário para escolher. */
class BuscarClientesController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $dados = $request->validate(['termo' => ['required', 'string', 'min:2', 'max:60']]);

        $clientes = Cliente::with('user')
            ->whereHas('user')
            ->busca($dados['termo'])
            ->orderBy(User::select('name')->whereColumn('users.id', 'clientes.user_id'))
            ->limit(10)
            ->get();

        return response()->json($clientes->map(fn (Cliente $cliente) => [
            'id' => $cliente->id,
            'codigo' => $cliente->getRouteKey(),
            'nome' => $cliente->user->name,
            'detalhe' => $cliente->documento ?? $cliente->user->email,
        ]));
    }
}
