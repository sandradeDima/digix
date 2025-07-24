<?php

namespace Database\Seeders;

use App\Models\MonedasPredefinidas;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class MonedasPredefinidasSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        
        $ingresos = [
            ['monto' => 10, 'color' => '#4CAF50', 'orden' => 1],
            ['monto' => 50, 'color' => '#8BC34A', 'orden' => 2],
            ['monto' => 100, 'color' => '#CDDC39', 'orden' => 3],
            ['monto' => 500, 'color' => '#FFEB3B', 'orden' => 4],
            ['monto' => 1000, 'color' => '#FFC107', 'orden' => 5],
        ];

        // Datos para tipo: retiro
        $retiros = [
            ['monto' => 10, 'color' => '#F44336', 'orden' => 1],
            ['monto' => 50, 'color' => '#E91E63', 'orden' => 2],
            ['monto' => 100, 'color' => '#9C27B0', 'orden' => 3],
            ['monto' => 500, 'color' => '#673AB7', 'orden' => 4],
            ['monto' => 1000, 'color' => '#3F51B5', 'orden' => 5],
        ];

        foreach ($ingresos as $data) {
            MonedasPredefinidas::create([
                'tipo' => 'ingreso',
                'monto' => $data['monto'],
                'color' => $data['color'],
                'orden' => $data['orden'],
            
            ]);
        }

        foreach ($retiros as $data) {
            MonedasPredefinidas::create([
                'tipo' => 'retiro',
                'monto' => $data['monto'],
                'color' => $data['color'],
                'orden' => $data['orden'],
             
            ]);
        }
    }
}
