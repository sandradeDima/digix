<?php

namespace Database\Seeders;

use App\Models\Partida;
use App\Models\Sala;
use App\Models\Silla;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;


class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::create([
            'name' => "player 1",
            'username' => "player1",
            'email' => "player1@player.com",
            'password' => Hash::make("player1"),
        ]);

        User::create([
                'name' => "player 2",
                'username' => "player2",
                'email' => "player2@player.com",
                'password' => Hash::make("player2"),
            ]
        );

        $sala=Sala::create([
            'codigo' => "sala-1",
            'estado' => "disponible",
            'descripcion' => "MESA DIGIXPOKER 1",
            'jugadores' => 0,
            'capacidad' => 2,
        ]);

        Silla::create([
            'estado' => "vacia",
            'posicion' => 1,
            'ganador' => false,
            'dealer' => false,
            'small_blind' => false,
            'big_blind' => false,
            'sala_id' => $sala->id,
        ]);
        Silla::create([
            'estado' => "vacia",
            'posicion' => 2,
            'ganador' => false,
            'dealer' => false,
            'small_blind' => false,
            'big_blind' => false,
            'sala_id' => $sala->id,
        ]);

        Sala::create([
            'codigo' => "sala-2",
            'estado' => "disponible",
            'descripcion' => "MESA DIGIXPOKER 2",
            'jugadores' => 0,
            'capacidad' => 0,
        ]);

        Sala::create([
            'codigo' => "sala-3",
            'estado' => "disponible",
            'descripcion' => "MESA DIGIXPOKER 3",
            'jugadores' => 0,
            'capacidad' => 0,
        ]);

        Sala::create([
            'codigo' => "sala-4",
            'estado' => "disponible",
            'descripcion' => "MESA DIGIXPOKER 4",
            'jugadores' => 0,
            'capacidad' => 0,
        ]);

        Sala::create([
            'codigo' => "sala-5",
            'estado' => "disponible",
            'descripcion' => "MESA DIGIXPOKER 5",
            'jugadores' => 0,
            'capacidad' => 0,
        ]);

        Sala::create([
            'codigo' => "sala-6",
            'estado' => "disponible",
            'descripcion' => "MESA DIGIXPOKER 6",
            'jugadores' => 0,
            'capacidad' => 0,
        ]);

        Sala::create([
            'codigo' => "sala-7",
            'estado' => "disponible",
            'descripcion' => "MESA DIGIXPOKER 7",
            'jugadores' => 0,
            'capacidad' => 0,
        ]);

        Sala::create([
            'codigo' => "sala-8",
            'estado' => "disponible",
            'descripcion' => "MESA DIGIXPOKER 8",
            'jugadores' => 0,
            'capacidad' => 0,
        ]);

        Sala::create([
            'codigo' => "sala-9",
            'estado' => "disponible",
            'descripcion' => "MESA DIGIXPOKER 9",
            'jugadores' => 0,
            'capacidad' => 0,
        ]);

        Sala::create([
            'codigo' => "sala-10",
            'estado' => "disponible",
            'descripcion' => "MESA DIGIXPOKER 10",
            'jugadores' => 0,
            'capacidad' => 0,
        ]);


    }
}
