<?php

namespace App\Http\Controllers;

use App\Enums\CodigoPerfil;
use App\Http\Requests\ClienteRequest;
use App\Models\Cliente;
use App\Models\Perfil;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ClienteController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Cliente::class);

        $clientes = Cliente::with('user.perfis')
            ->withCount('veiculos')
            ->busca($request->query('busca'))
            // O nome está na tabela users: ordenamos por uma subconsulta.
            ->orderBy(User::select('name')->whereColumn('users.id', 'clientes.user_id'))
            ->paginate(10)
            ->withQueryString();

        return view('clientes.index', compact('clientes'));
    }

    public function create(): View
    {
        Gate::authorize('create', Cliente::class);

        return view('clientes.create', ['cliente' => new Cliente]);
    }

    public function store(ClienteRequest $request): RedirectResponse
    {
        // Ou grava tudo (usuário, perfil e cliente), ou não grava nada.
        $cliente = DB::transaction(function () use ($request) {
            $user = User::create([
                ...$request->safe()->only(['name', 'email', 'telefone', 'endereco']),
                // Ninguém conhece esta senha: o cliente cria a dele em "Esqueci minha senha".
                'password' => Str::password(32),
            ]);

            $user->perfis()->attach(
                Perfil::where('codigo', CodigoPerfil::Cliente)->value('id'),
                ['inicio' => today()]
            );

            return $user->cliente()->create($request->safe()->only(['documento']));
        });

        return redirect()->route('clientes.show', $cliente)->with('sucesso', 'Cliente cadastrado.');
    }

    public function show(Cliente $cliente): View
    {
        Gate::authorize('view', $cliente);

        $cliente->load(['user.perfis', 'veiculos.modelo.marca']);

        $ordens = $cliente->ordens()
            ->with('veiculo.modelo.marca')
            ->latest('data_entrada')
            ->limit(10)
            ->get();

        return view('clientes.show', compact('cliente', 'ordens'));
    }

    public function edit(Cliente $cliente): View
    {
        Gate::authorize('update', $cliente);

        $cliente->load('user');

        return view('clientes.edit', compact('cliente'));
    }

    public function update(ClienteRequest $request, Cliente $cliente): RedirectResponse
    {
        DB::transaction(function () use ($request, $cliente) {
            $cliente->user->update($request->safe()->only(['name', 'email', 'telefone', 'endereco']));
            $cliente->update($request->safe()->only(['documento']));
        });

        return redirect()->route('clientes.show', $cliente)->with('sucesso', 'Cliente atualizado.');
    }

    public function destroy(Cliente $cliente): RedirectResponse
    {
        Gate::authorize('delete', $cliente);

        if ($cliente->veiculos()->exists()) {
            return back()->with('erro', 'Este cliente tem veículos. Exclua os veículos primeiro.');
        }

        // Excluímos o cadastro de cliente; a conta de acesso continua.
        $cliente->delete();

        return redirect()->route('clientes.index')->with('sucesso', 'Cliente excluído.');
    }
}
