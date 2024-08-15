<?php

namespace Database\Seeders;
use App\Models\Silla;
use App\Models\Mesa;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SillaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $mesas = Mesa::all();
        // foreach ($mesas as $fruit) {
        //     echo $fruit;
        // }
        $codInt=1;
        foreach ($mesas as $item_m) {
            for ($i=1; $i < 10 ; $i++) { 
                Silla::create([
                    'nro_silla'=>$i,
                    'codigo'=>'S0'.$codInt,
                    'orden' => $i,
                    'ganador' => false,
                    'estado_silla' => "disponible",
                    'mesa_id' => $item_m->id,
                ]);
                $codInt++;
            }
            
        }

    }
}
