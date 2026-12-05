<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    // Cria as tabelas num banco temporário na memória antes do teste.
    use RefreshDatabase;

    public function test_visitante_e_enviado_para_o_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_usuario_autenticado_ve_o_dashboard(): void
    {
        $this->actingAs(User::factory()->create())->get('/')->assertOk();
    }
}
