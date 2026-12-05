<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class EsqueciSenhaController extends Controller
{
    public function create(): View
    {
        return view('auth.esqueci-senha');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']], attributes: ['email' => 'e-mail']);

        Password::sendResetLink($request->only('email'));

        // A resposta é a mesma, exista o e-mail ou não.
        return back()->with('sucesso', 'Se o e-mail estiver cadastrado, você receberá um link em instantes.');
    }
}
