@use('Illuminate\Support\Number')

<x-layout :titulo="$cliente->user->name">
    @if ($cliente->user->anonimizado_em)
        <div class="alert alert-secondary d-flex align-items-center gap-2" role="status">
            <i class="fa-solid fa-user-slash" aria-hidden="true"></i>
            Os dados pessoais deste cliente foram anonimizados em {{ $cliente->user->anonimizado_em->format('d/m/Y') }}. As ordens e os pagamentos continuam guardados, sem identificar a pessoa.
        </div>
    @endif

    <div class="card mb-3">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">E-mail</dt>
                <dd class="col-sm-9">{{ $cliente->user->email }}</dd>

                <dt class="col-sm-3">Telefone</dt>
                <dd class="col-sm-9">{{ $cliente->user->telefone ?? '—' }}</dd>

                <dt class="col-sm-3">CPF/CNPJ</dt>
                <dd class="col-sm-9">{{ $cliente->documento ?? '—' }}</dd>

                <dt class="col-sm-3">Endereço</dt>
                <dd class="col-sm-9 mb-0">{{ $cliente->user->endereco ?? '—' }}</dd>
            </dl>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            Veículos
            {{-- Conta anonimizada não ganha cadastro novo: ela já não identifica ninguém. --}}
            @if (! $cliente->user->anonimizado_em && auth()->user()->can('create', App\Models\Veiculo::class))
                <a href="{{ route('veiculos.create', ['cliente_id' => $cliente->getRouteKey()]) }}" class="btn btn-sm btn-primary">
                    <i class="fa-solid fa-plus me-1"></i> Novo veículo
                </a>
            @endif
        </div>
        <ul class="list-group list-group-flush">
            @forelse ($cliente->veiculos as $veiculo)
                <li class="list-group-item">
                    <a href="{{ route('veiculos.show', $veiculo) }}">{{ $veiculo->descricao }} - {{ $veiculo->placa }}</a>
                </li>
            @empty
                <li class="list-group-item text-body-secondary">Nenhum veículo cadastrado.</li>
            @endforelse
        </ul>
    </div>

    <div class="card mb-3">
        <div class="card-header">Últimas ordens de serviço</div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <tbody>
                    @forelse ($ordens as $ordem)
                        <tr>
                            <td><a href="{{ route('ordens.show', $ordem) }}">OS {{ $ordem->id }}</a></td>
                            <td>{{ $ordem->data_entrada->format('d/m/Y') }}</td>
                            <td>{{ $ordem->veiculo->descricao }}</td>
                            <td><x-status-os :status="$ordem->status" /></td>
                            <td class="text-end">{{ Number::currency($ordem->total, in: 'BRL', locale: 'pt_BR') }}</td>
                        </tr>
                    @empty
                        <tr><td class="text-body-secondary">Nenhuma ordem de serviço.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if (auth()->user()->pode(App\Enums\Permissao::DadosGerir))
        <div class="card mb-3">
            <div class="card-header">Dados pessoais (LGPD)</div>
            <div class="card-body d-flex flex-wrap align-items-center gap-2">
                <a href="{{ route('clientes.dados', $cliente) }}" class="btn btn-outline-primary">
                    <i class="fa-solid fa-download me-1"></i> Exportar os dados do cliente
                </a>
                @unless ($cliente->user->anonimizado_em)
                    <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modal-anonimizar">
                        <i class="fa-solid fa-user-slash me-1"></i> Anonimizar
                    </button>
                @endunless
                <span class="form-text ms-md-2">A cópia vai para quem pediu, e o pedido fica registrado na auditoria.</span>
            </div>
        </div>

        @unless ($cliente->user->anonimizado_em)
            <x-modal id="modal-anonimizar" titulo="Anonimizar os dados do cliente" :acao="route('clientes.anonimizar', $cliente)"
                     botao="Anonimizar para sempre" icone="fa-user-slash" cor="danger">
                <p>Somem o nome, o e-mail, o telefone, o endereço, o documento e a foto. A conta deixa de entrar no sistema. Ordens e pagamentos continuam guardados, sem identificar a pessoa.</p>
                <p class="fw-semibold">Isto não tem volta.</p>
                <x-campo nome="confirmacao" rotulo="Digite ANONIMIZAR para confirmar" autocomplete="off" />
            </x-modal>
        @endunless
    @endif

    <a href="{{ route('clientes.index') }}" class="btn btn-outline-secondary">
        <i class="fa-solid fa-arrow-left me-1"></i> Voltar à lista
    </a>
    @can('update', $cliente)
        <a href="{{ route('clientes.edit', $cliente) }}" class="btn btn-primary">
            <i class="fa-solid fa-pen me-1"></i> Editar
        </a>
    @endcan
</x-layout>
