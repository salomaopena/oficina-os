<?php

namespace App\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * "Não pode, e o motivo é este": estoque insuficiente, ordem já fechada...
 * Não é um defeito do sistema, por isso não vai para o log.
 */
class RegraDaOficina extends RuntimeException implements ShouldntReport
{
    public function render(Request $request): RedirectResponse|JsonResponse
    {
        // Quem pediu com JavaScript recebe JSON; quem enviou um formulário volta à tela.
        if ($request->expectsJson()) {
            return response()->json(['message' => $this->getMessage()], 422);
        }

        return back()->withInput()->with('erro', $this->getMessage());
    }
}
