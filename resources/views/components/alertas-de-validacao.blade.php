{{-- Para telas sem campo próprio para cada erro, como os filtros. --}}
@if ($errors->any())
    <div class="alert alert-warning" role="alert">
        <ul class="mb-0">
            @foreach ($errors->all() as $erro)
                <li>{{ $erro }}</li>
            @endforeach
        </ul>
    </div>
@endif
