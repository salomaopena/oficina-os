<?php

namespace App\Http\Controllers;

use App\Models\Marca;
use Illuminate\Http\JsonResponse;

class ModelosDaMarcaController extends Controller
{
    /** Devolve JSON, não HTML: quem consome é o JavaScript da página. */
    public function __invoke(Marca $marca): JsonResponse
    {
        return response()->json(
            $marca->modelos()->orderBy('nome')->get(['id', 'nome'])
        );
    }
}
