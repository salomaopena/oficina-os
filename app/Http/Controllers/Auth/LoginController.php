<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        // A autenticação de verdade entra na próxima aula.
        return back()
            ->withInput($request->only('email'))
            ->with('sucesso', 'Formulário válido! Falta autenticar.');
    }
}
