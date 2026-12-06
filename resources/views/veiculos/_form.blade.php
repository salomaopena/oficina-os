@csrf

<div class="row">
    <div class="col-12">
        <x-busca-cliente :cliente="$cliente" />
    </div>

    <div class="col-md-6">
        <x-selecao nome="marca_id" rotulo="Marca" :opcoes="$marcas" :valor="$marcaId ?: null"
                   :codigos="$marcas->mapWithKeys(fn ($nome, $id) => [$id => \App\Models\Marca::codigoDe($id)])" />
    </div>
    <div class="col-md-6">
        <x-selecao nome="modelo_id" rotulo="Modelo" :opcoes="$modelos" :valor="$veiculo->modelo_id"
                   data-depende-de="marca_id" data-url="{{ route('marcas.modelos', '__ID__') }}" />
    </div>

    <div class="col-md-4">
        <x-campo nome="placa" rotulo="Placa" :valor="$veiculo->placa" maxlength="8" class="text-uppercase" />
    </div>
    <div class="col-md-4">
        <x-campo nome="ano" rotulo="Ano (opcional)" tipo="number" :valor="$veiculo->ano" />
    </div>
    <div class="col-md-4">
        <x-campo nome="km_atual" rotulo="Quilometragem" tipo="number" :valor="$veiculo->km_atual ?? 0" min="0" />
    </div>

    <div class="col-12">
        <x-campo nome="foto" rotulo="Foto (JPG, PNG ou WEBP, até 2 MB)" tipo="file" accept="image/jpeg,image/png,image/webp" />
    </div>
</div>

<div class="form-check mb-3">
    <input class="form-check-input" type="checkbox" id="ativo" name="ativo" value="1"
           @checked(old('_token') ? old('ativo') : $veiculo->ativo)>
    <label class="form-check-label" for="ativo">Veículo ativo</label>
</div>

<button type="submit" class="btn btn-primary">
    <i class="fa-solid fa-floppy-disk me-1"></i> Salvar
</button>
<a href="{{ route('veiculos.index') }}" class="btn btn-outline-secondary">Cancelar</a>
