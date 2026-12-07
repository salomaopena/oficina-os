<?php

use App\Http\Controllers\AgendamentoController;
use App\Http\Controllers\AnotacaoController;
use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\Auth\EsqueciSenhaController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RedefinirSenhaController;
use App\Http\Controllers\AvaliacaoController;
use App\Http\Controllers\AvaliacaoPublicaController;
use App\Http\Controllers\BuscarClientesController;
use App\Http\Controllers\BuscarUsuariosController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\ClienteDadosController;
use App\Http\Controllers\ContasAReceberController;
use App\Http\Controllers\EspecialidadeController;
use App\Http\Controllers\EstoqueController;
use App\Http\Controllers\FotoOsController;
use App\Http\Controllers\HabilidadeController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\ItemOsController;
use App\Http\Controllers\LixeiraController;
use App\Http\Controllers\MarcaController;
use App\Http\Controllers\MecanicoController;
use App\Http\Controllers\MeuPerfilController;
use App\Http\Controllers\MeusDadosController;
use App\Http\Controllers\ModeloController;
use App\Http\Controllers\ModelosDaMarcaController;
use App\Http\Controllers\OrcamentoController;
use App\Http\Controllers\OrcamentoPublicoController;
use App\Http\Controllers\OrdemPdfController;
use App\Http\Controllers\OrdemServicoController;
use App\Http\Controllers\PagamentoController;
use App\Http\Controllers\PermissoesDoUsuarioController;
use App\Http\Controllers\QuadroController;
use App\Http\Controllers\RelatorioController;
use App\Http\Controllers\ServicoController;
use App\Http\Controllers\StatusDaOrdemController;
use App\Http\Controllers\StatusDoAgendamentoController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\VeiculoController;
use App\Http\Controllers\VeiculosDoClienteController;
use Illuminate\Support\Facades\Route;

// Pública: o visitante vê a apresentação da oficina; quem entrou vê o painel.
Route::get('/', InicioController::class)->name('dashboard');

// Orçamento: o cliente responde SEM login, só com o link assinado que recebeu por e-mail.
// "signed" confere a assinatura e a validade; o throttle freia quem tentar adivinhar.
Route::middleware(['signed', 'throttle:30,1'])
    ->controller(OrcamentoPublicoController::class)
    ->prefix('orcamento/{orcamento}')
    ->group(function () {
        Route::get('/', 'mostrar')->name('orcamentos.mostrar');
        Route::post('/', 'responder')->name('orcamentos.decidir');
    });

// Avaliação do atendimento: também SEM login, com o link assinado do aviso de conclusão.
Route::middleware(['signed', 'throttle:30,1'])
    ->controller(AvaliacaoPublicaController::class)
    ->prefix('avaliacao/{ordem}')
    ->group(function () {
        Route::get('/', 'mostrar')->name('avaliacoes.mostrar');
        Route::post('/', 'responder')->name('avaliacoes.responder');
    });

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

    Route::view('/sobre', 'sobre')->name('sobre');

    Route::controller(MeuPerfilController::class)->prefix('meu-perfil')->name('perfil.')->group(function () {
        Route::get('/', 'edit')->name('edit');
        Route::put('/', 'update')->name('update');
        Route::put('/senha', 'senha')->name('senha');
    });

    Route::get('/meu-perfil/dados', [MeusDadosController::class, 'exportar'])->middleware('throttle:6,1')->name('perfil.dados');

    Route::middleware('permissao:dados.gerir')->controller(ClienteDadosController::class)->prefix('clientes/{cliente}')->name('clientes.')->group(function () {
        Route::get('/dados', 'exportar')->middleware('throttle:6,1')->name('dados');
        Route::post('/anonimizar', 'anonimizar')->name('anonimizar');
    });

    // Quem vê e quem altera veículos é decidido pela VeiculoPolicy.
    Route::resource('veiculos', VeiculoController::class);

    // As listas de apoio dos formulários (clientes, modelos de uma marca): quem cadastra ou edita precisa delas.
    Route::middleware('permissao:clientes.ver,veiculos.criar,veiculos.editar,ordens.criar,ordens.editar,agenda.gerir')->group(function () {
        // Antes do resource, senão "buscar" seria lido como o código de um cliente.
        Route::get('/clientes/buscar', BuscarClientesController::class)->name('clientes.buscar');
        Route::get('/clientes/{cliente}/veiculos', VeiculosDoClienteController::class)->name('clientes.veiculos');
    });

    Route::middleware('permissao:modelos.gerir,veiculos.criar,veiculos.editar')
        ->get('/marcas/{marca}/modelos', ModelosDaMarcaController::class)->name('marcas.modelos');

    // Cadastros: cada rota exige o privilégio da pessoa (o perfil só dá o padrão).
    // A Policy ainda confere cada ação (ver, criar, editar, excluir).
    Route::middleware('permissao:clientes.ver,clientes.criar,clientes.editar,clientes.excluir')
        ->resource('clientes', ClienteController::class);
    // Marcas se cadastram e editam numa janela da própria lista: não há telas create/edit.
    Route::middleware('permissao:marcas.gerir')
        ->resource('marcas', MarcaController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::middleware('permissao:modelos.gerir')
        ->resource('modelos', ModeloController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::middleware('permissao:relatorios.ver')
        ->controller(RelatorioController::class)->prefix('relatorios')->name('relatorios.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/exportar', 'exportar')->name('exportar');
        });

    Route::get('/avaliacoes', [AvaliacaoController::class, 'index'])->middleware('permissao:avaliacoes.ver')->name('avaliacoes.index');

    Route::get('/receber', ContasAReceberController::class)->middleware('permissao:receber.ver')->name('receber');

    Route::middleware('permissao:estoque.gerir')
        ->controller(EstoqueController::class)->prefix('estoque')->name('estoque.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{servico}', 'show')->name('show');
            Route::post('/{servico}/entrada', 'entrada')->name('entrada');
            Route::post('/{servico}/ajuste', 'ajuste')->name('ajuste');
        });

    Route::middleware('permissao:servicos.gerir')
        ->resource('servicos', ServicoController::class)->except('show');

    Route::middleware('permissao:mecanicos.gerir')->group(function () {
        // Quem cadastra mecânicos procura a pessoa entre os usuários.
        Route::get('/usuarios/buscar', BuscarUsuariosController::class)->name('usuarios.buscar');
        Route::resource('mecanicos', MecanicoController::class)->except('show');
        Route::resource('especialidades', EspecialidadeController::class)->only(['index', 'store', 'destroy']);
        Route::resource('habilidades', HabilidadeController::class)->only(['index', 'store', 'destroy']);
    });

    Route::get('/auditoria', [AuditoriaController::class, 'index'])->middleware('permissao:auditoria.ver')->name('auditoria.index');

    Route::middleware('permissao:lixeira.gerir')
        ->controller(LixeiraController::class)->prefix('lixeira')->name('lixeira.')->group(function () {
            Route::get('/{tipo?}', 'index')->name('index');
            Route::patch('/{tipo}/{codigo}', 'restaurar')->name('restaurar');
        });

    // Contas e privilégios: SÓ o administrador. Não é um privilégio que se empreste,
    // senão quem o recebesse daria a si mesmo todos os outros.
    Route::middleware('perfil:ADMIN')->group(function () {
        Route::resource('usuarios', UsuarioController::class)->except('show');

        Route::controller(PermissoesDoUsuarioController::class)
            ->prefix('usuarios/{usuario}/permissoes')->name('usuarios.permissoes.')->group(function () {
                Route::get('/', 'edit')->name('edit');
                Route::put('/', 'update')->name('update');
                Route::delete('/', 'destroy')->name('destroy');
            });
    });

    // O nome não começa com "ordens." para o menu não marcar os dois itens.
    Route::get('/ordens/quadro', QuadroController::class)->name('quadro');

    Route::get('/ordens/{ordem}/pdf', OrdemPdfController::class)->name('ordens.pdf');

    Route::patch('/ordens/{ordem}/status', StatusDaOrdemController::class)->name('ordens.status');

    Route::post('/ordens/{ordem}/anotacoes', AnotacaoController::class)->name('ordens.anotacoes');

    // {item} precisa pertencer à {ordem}: o controller confere.
    Route::controller(ItemOsController::class)
        ->prefix('ordens/{ordem}/itens')
        ->name('ordens.itens.')
        ->group(function () {
            Route::post('/', 'store')->name('store');
            Route::delete('/{item}', 'destroy')->name('destroy');
        });

    Route::post('/ordens/{ordem}/orcamentos', OrcamentoController::class)->name('ordens.orcamentos.store');

    // A agenda: ver o dia é de quem trabalha na oficina; marcar e dar baixa, de quem tem o privilégio.
    Route::get('/agenda', [AgendamentoController::class, 'index'])->middleware('permissao:agenda.ver,agenda.gerir')->name('agenda.index');
    Route::middleware('permissao:agenda.gerir')->prefix('agenda')->name('agenda.')->group(function () {
        Route::get('/nova', [AgendamentoController::class, 'create'])->name('create');
        Route::post('/', [AgendamentoController::class, 'store'])->name('store');
        Route::patch('/{agendamento}/status', StatusDoAgendamentoController::class)->name('status');
    });

    // A foto tem o mesmo dono que a ordem: o controller confere (e a Policy decide quem vê).
    Route::controller(FotoOsController::class)
        ->prefix('ordens/{ordem}/fotos')
        ->name('ordens.fotos.')
        ->group(function () {
            Route::post('/', 'store')->name('store');
            Route::get('/{foto}', 'show')->name('show');
            Route::delete('/{foto}', 'destroy')->name('destroy');
        });

    Route::controller(PagamentoController::class)
        ->prefix('ordens/{ordem}/pagamentos')
        ->name('ordens.pagamentos.')
        ->group(function () {
            Route::post('/', 'store')->name('store');
            Route::delete('/{pagamento}', 'destroy')->name('destroy');
        });

    Route::controller(OrdemServicoController::class)
        ->prefix('ordens')
        ->name('ordens.')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/nova', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::put('/{ordem}', 'update')->name('update');
            Route::get('/{ordem}', 'show')->name('show');
        });
});
