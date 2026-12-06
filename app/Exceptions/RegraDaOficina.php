<?php

namespace App\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\RedirectResponse;
use RuntimeException;

/**
 * "Não pode, e o motivo é este": estoque insuficiente, ordem já fechada...
 * Não é um defeito do sistema, por isso não vai para o log.
 */
class RegraDaOficina extends RuntimeException implements ShouldntReport
{
    public function render(): RedirectResponse
    {
        return back()->withInput()->with('erro', $this->getMessage());
    }
}
