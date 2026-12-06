<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Veiculo;
use Illuminate\Http\JsonResponse;

class VeiculosDoClienteController extends Controller
{
    public function __invoke(Cliente $cliente): JsonResponse
    {
        $veiculos = $cliente->veiculos()
            ->where('ativo', true)
            ->with('modelo.marca')
            ->orderBy('placa')
            ->get();

        // Mandamos só o que o <select> precisa: id e nome.
        return response()->json(
            $veiculos->map(fn (Veiculo $veiculo) => ['id' => $veiculo->id, 'codigo' => $veiculo->getRouteKey(), 'nome' => $veiculo->identificacao])
        );
    }
}
