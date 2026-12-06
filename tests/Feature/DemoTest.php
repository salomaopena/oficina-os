<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

describe('oficina:reiniciar-demo', function () {
    it('se recusa a apagar um servidor que não é de demonstração', function () {
        config(['oficina.demo' => false]);
        User::factory()->create(['email' => 'dona@oficina-de-verdade.com']);

        $this->artisan('oficina:reiniciar-demo')->expectsOutputToContain('Recusado')->assertFailed();

        expect(User::where('email', 'dona@oficina-de-verdade.com')->exists())->toBeTrue();
    });

    it('zera os dados e devolve as contas de teste, mesmo com o ambiente em produção', function () {
        // O migrate:fresh recria as tabelas, e isso não pode acontecer dentro da transação do teste.
        DB::rollBack();

        config(['oficina.demo' => true]);
        $this->app['env'] = 'production';
        User::factory()->create(['email' => 'visitante@exemplo.com']);

        $this->artisan('oficina:reiniciar-demo')->assertSuccessful();

        expect(User::where('email', 'visitante@exemplo.com')->exists())->toBeFalse()
            ->and(User::where('email', 'admin@oficina.test')->exists())->toBeTrue()
            ->and(User::where('email', 'cliente@oficina.test')->exists())->toBeTrue();
    });

    it('está agendado, mas só roda quando o modo demonstração está ligado', function () {
        $this->artisan('schedule:list')->expectsOutputToContain('oficina:reiniciar-demo')->assertSuccessful();
    });
});

describe('a tela de login', function () {
    it('mostra as contas de teste só no servidor de demonstração', function () {
        config(['oficina.demo' => false]);
        $this->get('/login')->assertDontSee('admin@oficina.test');

        config(['oficina.demo' => true]);
        $this->get('/login')->assertSee('Ambiente de demonstração')->assertSee('admin@oficina.test');
    });
});

describe('oficina:verificar e o modo demonstração', function () {
    it('reprova um servidor de verdade com OFICINA_DEMO ligado', function () {
        config(['oficina.demo' => true]);

        $this->artisan('oficina:verificar')->expectsOutputToContain('apaga o banco toda madrugada')->assertFailed();
    });

    it('aceita as contas de teste quando o servidor é declarado de demonstração', function () {
        config(['oficina.demo' => true]);
        User::factory()->create(['email' => 'admin@oficina.test']);

        Artisan::call('oficina:verificar', ['--demo' => true]);

        expect(Artisan::output())->not->toContain('Apague os usuários');
    });
});
