<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;

use App\Models\MonedasPredefinidas;
use App\Models\MotivoRetiro;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
    
     
     /*
        $this->call(UserSeeder::class);
        $this->call(CartasSeeder::class);
        $this->call(SillaSeeder::class);
   */
       
        /*
         $this->call(MotivoRetiroSeeder::class);
             $this->call(MonedasPredefinidasSeeder::class);
             */
            $this->call(ConfiguracionSeeder::class);
    }
}
