@csrf

<div class="row">
    <div class="col-md-6">
        <x-campo nome="name" rotulo="Nome" :valor="$cliente->user?->name" autofocus />
    </div>
    <div class="col-md-6">
        <x-campo nome="email" rotulo="E-mail" tipo="email" :valor="$cliente->user?->email" />
    </div>
    <div class="col-md-6">
        <x-campo nome="telefone" rotulo="Telefone" :valor="$cliente->user?->telefone" maxlength="20" />
    </div>
    <div class="col-md-6">
        <x-campo nome="documento" rotulo="CPF/CNPJ (opcional)" :valor="$cliente->documento" />
    </div>
    <div class="col-12">
        <x-campo nome="endereco" rotulo="Endereço (opcional)" :valor="$cliente->user?->endereco" />
    </div>
</div>

<button type="submit" class="btn btn-primary">
    <i class="fa-solid fa-floppy-disk me-1"></i> Salvar
</button>
<a href="{{ route('clientes.index') }}" class="btn btn-outline-secondary">Cancelar</a>
