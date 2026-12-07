<?php

namespace App\Http\Controllers;

use App\Enums\CodigoPerfil;
use App\Http\Requests\UsuarioRequest;
use App\Models\Perfil;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    private const CONTA_ANONIMIZADA = 'Esta conta foi anonimizada e não se edita mais.';

    public function index(Request $request): View
    {
        $usuarios = User::with('perfis')
            ->busca($request->query('busca'))
            ->when($request->query('perfil'), fn (Builder $query, string $codigo) => $query->whereHas(
                'perfis', fn (Builder $q) => $q->where('codigo', $codigo)
            ))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('usuarios.index', [
            'usuarios' => $usuarios,
            'perfis' => Perfil::orderBy('nome')->get(),
        ]);
    }

    public function create(): View
    {
        return view('usuarios.create', $this->dadosDoFormulario(new User(['ativo' => true])));
    }

    public function store(UsuarioRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $usuario = User::create($request->safe()->except('perfis'));

            $this->sincronizarPerfis($usuario, $request->validated('perfis'));
        });

        return redirect()->route('usuarios.index')->with('sucesso', 'Usuário cadastrado.');
    }

    public function edit(User $usuario): View|RedirectResponse
    {
        if ($usuario->anonimizado_em) {
            return redirect()->route('usuarios.index')->with('erro', self::CONTA_ANONIMIZADA);
        }

        return view('usuarios.edit', $this->dadosDoFormulario($usuario));
    }

    public function update(UsuarioRequest $request, User $usuario): RedirectResponse
    {
        // Senão bastaria trocar o e-mail e a senha por aqui para trazer a conta de volta, desfazendo o pedido da pessoa.
        if ($usuario->anonimizado_em) {
            return redirect()->route('usuarios.index')->with('erro', self::CONTA_ANONIMIZADA);
        }

        $dados = $request->safe()->except('perfis');
        $trocouSenha = filled($dados['password'] ?? null);

        if (! $trocouSenha) {
            unset($dados['password']);
        }

        DB::transaction(function () use ($request, $usuario, $dados) {
            $usuario->update($dados);

            $this->sincronizarPerfis($usuario, $request->validated('perfis'));
        });

        // Conta desativada ou senha trocada: quem estava logado com ela sai.
        if (! $request->user()->is($usuario) && (! $usuario->ativo || $trocouSenha)) {
            $usuario->encerrarSessoes();
        }

        return redirect()->route('usuarios.index')->with('sucesso', 'Usuário atualizado.');
    }

    public function destroy(Request $request, User $usuario): RedirectResponse
    {
        if ($request->user()->is($usuario)) {
            return back()->with('erro', 'Você não pode excluir a própria conta.');
        }

        if ($usuario->cliente()->exists() || $usuario->mecanico()->exists()) {
            return back()->with('erro', 'Exclua antes o cadastro de cliente ou de mecânico desta pessoa.');
        }

        $usuario->delete();
        $usuario->encerrarSessoes();

        return redirect()->route('usuarios.index')->with('sucesso', 'Usuário excluído.');
    }

    private function dadosDoFormulario(User $usuario): array
    {
        return [
            'usuario' => $usuario,
            'perfis' => Perfil::orderBy('nome')->get(),
            'perfisDoUsuario' => $usuario->exists ? $usuario->perfisEmVigor()->pluck('perfis.id')->all() : [],
        ];
    }

    /** Deixa os perfis iguais aos marcados, sem perder a data de início de quem já tinha. */
    private function sincronizarPerfis(User $usuario, array $ids): void
    {
        $atuais = $usuario->perfisEmVigor()->get()->keyBy('id');

        $lista = collect($ids)->mapWithKeys(fn ($id) => [
            $id => $atuais->has($id)
                ? ['inicio' => $atuais[$id]->pivot->inicio, 'fim' => $atuais[$id]->pivot->fim]
                : ['inicio' => today(), 'fim' => null],
        ]);

        $usuario->perfis()->sync($lista);

        // Quem ganha o perfil de cliente precisa do cadastro de cliente.
        if ($usuario->perfis()->where('codigo', CodigoPerfil::Cliente)->exists()) {
            $cliente = $usuario->cliente()->withTrashed()->firstOrCreate([]);

            if ($cliente->trashed()) {
                $cliente->restore();
            }
        }
    }
}
