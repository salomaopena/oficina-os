<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\File;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // O livro de esquecidos é um arquivo de verdade: o teste nunca escreve no de verdade.
        $this->livro = sys_get_temp_dir().'/oficina-livro-'.getmypid().'/livro.jsonl';
        config(['oficina.livro_de_esquecidos' => $this->livro]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(dirname($this->livro));

        parent::tearDown();
    }

    protected string $livro;
}
