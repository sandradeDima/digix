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
            ['monto' => 10, 'color' => '#4CAF50'  ],
            ['monto' => 50, 'color' => '#8BC34A'  ],
            ['monto' => 100, 'color' => '#CDDC39'  ],
            ['monto' => 500, 'color' => '#FFEB3B'  ],
            ['monto' => 1000, 'color' => '#FFC107' ],
        ];

        // Datos para tipo: retiro
        $retiros = [
            ['monto' => 10, 'color' => '#F44336'],
            ['monto' => 50, 'color' => '#E91E63' ],
            ['monto' => 100, 'color' => '#9C27B0' ],
            ['monto' => 500, 'color' => '#673AB7' ],
            ['monto' => 1000, 'color' => '#3F51B5' ],
        ];

        foreach ($ingresos as $data) {
            MonedasPredefinidas::create([
                'tipo' => 'ingreso',
                'monto' => $data['monto'],
                'color' => $data['color'],
            
            
            ]);
        }

        foreach ($retiros as $data) {
            MonedasPredefinidas::create([
                'tipo' => 'retiro',
                'monto' => $data['monto'],
                'color' => $data['color'],
            
             
            ]);
        }
    }
}
