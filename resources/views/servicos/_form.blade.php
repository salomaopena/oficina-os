@use('App\Enums\TipoServico')

@csrf

<div class="row">
    <div class="col-12">
        <x-campo nome="nome" rotulo="Nome" :valor="$servico->nome" maxlength="100" />
    </div>

    <div class="col-md-4">
        <x-selecao nome="tipo" rotulo="Tipo" :opcoes="TipoServico::opcoes()" :valor="$servico->tipo->value" />
    </div>
    <div class="col-md-4">
        <x-campo nome="preco" rotulo="Preço (R$)" inputmode="decimal" placeholder="0,00"
                 :valor="$servico->preco === null ? null : number_format($servico->preco, 2, ',', '.')" />
    </div>
    <div class="col-md-4" data-mostrar-quando="tipo" data-valor="{{ TipoServico::Peca->value }}">
        @if ($servico->exists)
            <label class="form-label">Estoque</label>
            <div class="form-control-plaintext">
                {{ $servico->estoque }}
                <a href="{{ route('estoque.show', $servico) }}" class="ms-2 small">movimentar</a>
            </div>
        @else
            <x-campo nome="estoque" rotulo="Estoque inicial" tipo="number" :valor="$servico->estoque" min="0" />
        @endif
    </div>
</div>

<div class="mb-3">
    <label for="descricao" class="form-label">Descrição (opcional)</label>
    <textarea id="descricao" name="descricao" rows="3"
              class="form-control @error('descricao') is-invalid @enderror">{{ old('descricao', $servico->descricao) }}</textarea>
    @error('descricao')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="form-check mb-3">
    <input class="form-check-input" type="checkbox" id="ativo" name="ativo" value="1"
           @checked(old('_token') ? old('ativo') : $servico->ativo)>
    <label class="form-check-label" for="ativo">Disponível para novas ordens</label>
</div>

<button type="submit" class="btn btn-primary">
    <i class="fa-solid fa-floppy-disk me-1"></i> Salvar
</button>
<a href="{{ route('servicos.index') }}" class="btn btn-outline-secondary">Cancelar</a>
