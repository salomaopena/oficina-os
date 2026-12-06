@use('Illuminate\Support\Number')

<x-layout titulo="Dashboard"
          :subtitulo="'Olá, ' . auth()->user()->name . '. Hoje é ' . today()->translatedFormat('l, j \d\e F') . '.'">
    <div class="row g-3">
        <div class="col-sm-6 col-xl">
            <x-card-indicador titulo="Ordens de serviço" :valor="$totalOrdens" icone="fa-clipboard-list"
                              :href="route('ordens.index')" />
        </div>
        <div class="col-sm-6 col-xl">
            <x-card-indicador titulo="Pendentes" :valor="$pendentes" icone="fa-clock" cor="warning"
                              :href="route('ordens.index', ['status' => 'pendente'])" />
        </div>
        <div class="col-sm-6 col-xl">
            <x-card-indicador titulo="Em andamento" :valor="$emAndamento" icone="fa-wrench"
                              :href="route('ordens.index', ['status' => 'em_andamento'])" />
        </div>
        @can('ver-faturamento')
            <div class="col-sm-6 col-xl">
                <x-card-indicador titulo="Faturamento"
                                  :valor="Number::currency($faturamento, in: 'BRL', locale: 'pt_BR', precision: 0)"
                                  icone="fa-sack-dollar" cor="success" />
            </div>
        @endcan
        {{-- O cartão e a tela de contas a receber seguem o MESMO privilégio: quem vê o total consegue abrir a lista. --}}
        @if (auth()->user()->pode(\App\Enums\Permissao::ReceberVer))
            <div class="col-sm-6 col-xl">
                <x-card-indicador titulo="A receber"
                                  :valor="Number::currency($aReceber, in: 'BRL', locale: 'pt_BR', precision: 0)"
                                  icone="fa-hand-holding-dollar" cor="warning" :href="route('receber')" />
            </div>
        @endif
    </div>

    @if (! is_null($porStatus))
        <div class="row g-3 mt-0">
            @if (! is_null($porMes))
                <div class="col-xl-7">
                    <x-grafico tipo="faturamento" titulo="Faturamento dos últimos 6 meses" :dados="$porMes" moeda />
                </div>
            @endif

            <div @class(['col-xl-5' => ! is_null($porMes), 'col-xl-8' => is_null($porMes)])>
                <x-grafico tipo="status" titulo="Ordens por status" :dados="$porStatus" />
            </div>
        </div>
    @endif

    @if (! is_null($fila))
        @include('dashboard-partes.fila-mecanico')
    @endif

    @if (! is_null($meusCarros))
        @include('dashboard-partes.meus-carros')
    @endif
</x-layout>
