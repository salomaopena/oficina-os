@use('Illuminate\Support\Number')

<x-layout titulo="Dashboard">
    <div class="row g-3">
        <div class="col-sm-6 col-xl-3">
            <x-card-indicador titulo="Ordens de serviço" :valor="$totalOrdens" icone="fa-clipboard-list" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-card-indicador titulo="Pendentes" :valor="$pendentes" icone="fa-clock" cor="warning" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-card-indicador titulo="Em andamento" :valor="$emAndamento" icone="fa-wrench" />
        </div>
        @can('ver-faturamento')
            <div class="col-sm-6 col-xl-3">
                <x-card-indicador titulo="Faturamento"
                                  :valor="Number::currency($faturamento, in: 'BRL', locale: 'pt_BR')"
                                  icone="fa-sack-dollar" cor="success" />
            </div>
        @endcan
    </div>
</x-layout>
