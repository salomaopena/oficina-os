<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('inicio');

Route::view('/sobre', 'sobre')->name('sobre');

Route::prefix('ordens')->name('ordens.')->group(function () {
    Route::get('/', function () {
        return 'Lista de ordens de serviço';
    })->name('index');

    Route::get('/{numero}', function (int $numero) {
        return "Ordem de serviço nº {$numero}";
    })->whereNumber('numero')->name('show');
});
