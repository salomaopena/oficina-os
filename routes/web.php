<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrdemServicoController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('dashboard');

Route::view('/sobre', 'sobre')->name('sobre');

Route::controller(OrdemServicoController::class)
    ->prefix('ordens')
    ->name('ordens.')
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{numero}', 'show')->whereNumber('numero')->name('show');
        Route::post('/{numero}/concluir', 'concluir')->whereNumber('numero')->name('concluir');
    });
