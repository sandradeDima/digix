<?php

namespace Database\Seeders;

use App\Models\Configuraciones;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ConfiguracionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

            Configuraciones::create([
                'codigo' => 'FICHA_MONTO_MAXIMO',
                'valor' => 10000,
                'slug' => 'configuracion -1',
            ]);
            Configuraciones::create([
                'codigo' => 'N8N_URL_JSON_INICIAL',
                'valor' => 'http://localhost:5678/webhook/e17f290c-81c4-442e-9059-43d2fa69e53b',
                'slug' => 'configuracion -2',
            ]);


    }
}
