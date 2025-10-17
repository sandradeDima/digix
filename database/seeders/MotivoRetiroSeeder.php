<?php

namespace Database\Seeders;

use App\Models\Motivo;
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
          $descripcionesIngreso = [
                'Recarga manual',
                'Recarga automática',
                'Promoción / Bono',
                'Premio ganado',
                'Devolución por error',
                'Ajuste administrativo',
                'Transferencia de otro usuario',
                'Depósito bancario',
                'Recuperación de saldo',
                'Compensación por fallo técnico'
            ];

        foreach ($descripciones as $descripcion) {
             
            $motivo = Motivo::create([
                'descripcion' => $descripcion,
                'tipo'=>'retiro'
            ]);
         
            $motivo->save();
        }
        foreach ($descripcionesIngreso as $descripcionIng) {
             
            $motivo = Motivo::create([
                'descripcion' => $descripcionIng,
                'tipo'=>'ingreso'
            ]);
         
            $motivo->save();
        }
    }
}
