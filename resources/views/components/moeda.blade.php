@use('Illuminate\Support\Number')
@props(['valor'])

{{ Number::currency($valor, in: 'BRL', locale: 'pt_BR') }}
