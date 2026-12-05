<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrdemServicoController;
use Illuminate\Support\Facades\Route;

Route::controller(LoginController::class)->group(function () {
    Route::get('/login', 'create')->name('login');
    Route::post('/login', 'store')->name('login.store');
});

Route::get('/', DashboardController::class)->name('dashboard');

Route::view('/sobre', 'sobre')->name('sobre');

Route::controller(OrdemServicoController::class)
    ->prefix('ordens')
    ->name('ordens.')
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{ordem}', 'show')->whereNumber('ordem')->name('show');
        Route::post('/{ordem}/concluir', 'concluir')->whereNumber('ordem')->name('concluir');
    });
