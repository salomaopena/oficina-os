<?php

use App\Http\Controllers\AnotacaoController;
use App\Http\Controllers\Auth\EsqueciSenhaController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RedefinirSenhaController;
use App\Http\Controllers\BuscarClientesController;
use App\Http\Controllers\BuscarUsuariosController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\ContasAReceberController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EspecialidadeController;
use App\Http\Controllers\EstoqueController;
use App\Http\Controllers\HabilidadeController;
use App\Http\Controllers\ItemOsController;
use App\Http\Controllers\LixeiraController;
use App\Http\Controllers\MarcaController;
use App\Http\Controllers\MecanicoController;
use App\Http\Controllers\MeuPerfilController;
use App\Http\Controllers\ModeloController;
use App\Http\Controllers\ModelosDaMarcaController;
use App\Http\Controllers\OrdemPdfController;
use App\Http\Controllers\OrdemServicoController;
use App\Http\Controllers\PagamentoController;
use App\Http\Controllers\QuadroController;
use App\Http\Controllers\RelatorioController;
use App\Http\Controllers\ServicoController;
use App\Http\Controllers\StatusDaOrdemController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\VeiculoController;
use App\Http\Controllers\VeiculosDoClienteController;
use Illuminate\Support\Facades\Route;

// Só para quem NÃO entrou
Route::middleware('guest')->controller(LoginController::class)->group(function () {
    Route::get('/login', 'create')->name('login');
    Route::post('/login', 'store')->name('login.store');
});

Route::middleware('guest')->group(function () {
    Route::controller(EsqueciSenhaController::class)->group(function () {
        Route::get('/esqueci-senha', 'create')->name('password.request');
        Route::post('/esqueci-senha', 'store')->middleware('throttle:6,1')->name('password.email');
    });

    Route::controller(RedefinirSenhaController::class)->group(function () {
        // O nome "password.reset" é o que o Laravel usa para montar o link do e-mail.
        Route::get('/redefinir-senha/{token}', 'create')->name('password.reset');
        Route::post('/redefinir-senha', 'store')->name('password.update');
    });
});

// Só para quem entrou
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', DashboardController::class)->name('dashboard');

    Route::view('/sobre', 'sobre')->name('sobre');

    Route::controller(MeuPerfilController::class)->prefix('meu-perfil')->name('perfil.')->group(function () {
        Route::get('/', 'edit')->name('edit');
        Route::put('/', 'update')->name('update');
        Route::put('/senha', 'senha')->name('senha');
    });

    // Quem vê e quem altera veículos é decidido pela VeiculoPolicy.
    Route::resource('veiculos', VeiculoController::class);

    // Cadastros da equipe: administrador e atendente
    Route::middleware('perfil:ADMIN,ATENDENTE')->group(function () {
        // Antes do resource, senão "buscar" seria lido como o número de um cliente.
        Route::get('/clientes/buscar', BuscarClientesController::class)->name('clientes.buscar');
        Route::resource('clientes', ClienteController::class);
        Route::get('/clientes/{cliente}/veiculos', VeiculosDoClienteController::class)->name('clientes.veiculos');
        // Marcas se cadastram e editam numa janela da própria lista: não há telas create/edit.
        Route::resource('marcas', MarcaController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('modelos', ModeloController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::get('/marcas/{marca}/modelos', ModelosDaMarcaController::class)->name('marcas.modelos');
    });

    // Preços e catálogo: só o administrador
    Route::middleware('perfil:ADMIN')->group(function () {
        Route::controller(RelatorioController::class)->prefix('relatorios')->name('relatorios.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/exportar', 'exportar')->name('exportar');
        });

        Route::get('/receber', ContasAReceberController::class)->name('receber');

        Route::controller(EstoqueController::class)->prefix('estoque')->name('estoque.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{servico}', 'show')->whereNumber('servico')->name('show');
            Route::post('/{servico}/entrada', 'entrada')->whereNumber('servico')->name('entrada');
            Route::post('/{servico}/ajuste', 'ajuste')->whereNumber('servico')->name('ajuste');
        });

        Route::resource('usuarios', UsuarioController::class)->except('show');
        Route::resource('servicos', ServicoController::class)->except('show');
        // Antes do resource, senão "buscar" seria lido como o número de um usuário.
        Route::get('/usuarios/buscar', BuscarUsuariosController::class)->name('usuarios.buscar');
        Route::resource('mecanicos', MecanicoController::class)->except('show');
        Route::resource('especialidades', EspecialidadeController::class)->only(['index', 'store', 'destroy']);
        Route::resource('habilidades', HabilidadeController::class)->only(['index', 'store', 'destroy']);

        Route::controller(LixeiraController::class)->prefix('lixeira')->name('lixeira.')->group(function () {
            Route::get('/{tipo?}', 'index')->name('index');
            Route::patch('/{tipo}/{id}', 'restaurar')->whereNumber('id')->name('restaurar');
        });
    });

    // O nome não começa com "ordens." para o menu não marcar os dois itens.
    Route::get('/ordens/quadro', QuadroController::class)->name('quadro');

    Route::get('/ordens/{ordem}/pdf', OrdemPdfController::class)->whereNumber('ordem')->name('ordens.pdf');

    Route::patch('/ordens/{ordem}/status', StatusDaOrdemController::class)->whereNumber('ordem')->name('ordens.status');

    Route::post('/ordens/{ordem}/anotacoes', AnotacaoController::class)->whereNumber('ordem')->name('ordens.anotacoes');

    // {item} precisa pertencer à {ordem}: o controller confere.
    Route::controller(ItemOsController::class)
        ->prefix('ordens/{ordem}/itens')
        ->name('ordens.itens.')
        ->group(function () {
            Route::post('/', 'store')->name('store');
            Route::delete('/{item}', 'destroy')->whereNumber('item')->name('destroy');
        });

    Route::controller(PagamentoController::class)
        ->prefix('ordens/{ordem}/pagamentos')
        ->name('ordens.pagamentos.')
        ->group(function () {
            Route::post('/', 'store')->name('store');
            Route::delete('/{pagamento}', 'destroy')->whereNumber('pagamento')->name('destroy');
        });

    Route::controller(OrdemServicoController::class)
        ->prefix('ordens')
        ->name('ordens.')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/nova', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::put('/{ordem}', 'update')->whereNumber('ordem')->name('update');
            Route::get('/{ordem}', 'show')->whereNumber('ordem')->name('show');
        });
});
