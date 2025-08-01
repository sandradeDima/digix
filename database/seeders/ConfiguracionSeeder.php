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
           
                'monto_ficha_tope' => 10000,
                'slug' => 'configuracion -1',
            
             
            ]);
        
    }
}
