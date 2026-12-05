<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // Mesma semente, mesmos dados "aleatórios" em todo computador.
        fake()->seed(2026);

        // A ordem importa: cada seeder usa o que o anterior criou.
        $this->call([
            PerfilSeeder::class,
            MenuSeeder::class,
            CatalogoSeeder::class,
            UsuarioSeeder::class,
        ]);

        if (! app()->isProduction()) {
            $this->call(DemonstracaoSeeder::class);
        }
    }
}
