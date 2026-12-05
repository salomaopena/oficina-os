@use('Illuminate\Support\Number')

<x-layout titulo="Dashboard">
    <div class="row g-3">
        <div class="col-sm-6 col-lg-3">
            <div class="card">
                <div class="card-body">
                    <div class="text-body-secondary">Ordens de serviço</div>
                    <div class="fs-3 fw-bold">{{ $totalOrdens }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card">
                <div class="card-body">
                    <div class="text-body-secondary">Pendentes</div>
                    <div class="fs-3 fw-bold">{{ $pendentes }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card">
                <div class="card-body">
                    <div class="text-body-secondary">Em andamento</div>
                    <div class="fs-3 fw-bold">{{ $emAndamento }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card">
                <div class="card-body">
                    <div class="text-body-secondary">Faturamento</div>
                    <div class="fs-3 fw-bold">{{ Number::currency($faturamento, in: 'BRL', locale: 'pt_BR') }}</div>
                </div>
            </div>
        </div>
    </div>
</x-layout>
