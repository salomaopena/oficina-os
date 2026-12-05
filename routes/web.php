<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/ola', function () {
    return 'Oficina aberta! Bem-vindo ao ' . config('app.name');
});
