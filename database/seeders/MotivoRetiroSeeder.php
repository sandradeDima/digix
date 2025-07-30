<?php

namespace Database\Seeders;

use App\Models\MotivoRetiro;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class MotivoRetiroSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        
          $descripciones = [
            'Error en la apuesta',
            'Cambio de decisión',
            'Finalización de juego',
            'Problema técnico',
            'Retiro voluntario'
        ];

        foreach ($descripciones as $descripcion) {
             
            $motivo = MotivoRetiro::create([
                'descripcion' => $descripcion,
            ]);
         
            $motivo->save();
        }
    }
}
