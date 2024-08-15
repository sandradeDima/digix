<?php

namespace Database\Seeders;

use App\Models\Partida;
use App\Models\Mesa;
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
            'name' => "admin",
            'username' => "admin",
            'email' => "admin@gmail.com",
            'password' => Hash::make("mipassword"),
            'rol'=>'administrador'
        ]);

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

        Mesa::create([
            'codigo' => "mesa-1",
            'estado_mesa' => "disponible",
            'descripcion' => "MESA DIGIXPOKER 1",
            'max_jugadores' => 9,
            'min_apuesta' => 10,
            // 'estado_mesa' => 'inactivo',
           
        ]);

        // Silla::create([
        //     'estado' => "vacia",
        //     'posicion' => 1,
        //     'ganador' => false,
        //     'mesa_id' => $mesa->id,
        // ]);
        // Silla::create([
        //     'estado' => "vacia",
        //     'posicion' => 9,
        //     'ganador' => false,
        //     'mesa_id' => $mesa->id,
        // ]);

        Mesa::create([
            'codigo' => "mesa-2",
            'estado_mesa' => "disponible",
            'descripcion' => "MESA DIGIXPOKER 9",
            'max_jugadores' => 9,
            'min_apuesta' => 10,
            // 'estado_mesa' => 'inactivo',
        ]);

        Mesa::create([
            'codigo' => "mesa-3",
            'estado_mesa' => "disponible",
            'descripcion' => "MESA DIGIXPOKER 3",
            'max_jugadores' => 9,
            'min_apuesta' => 10,
            // 'estado_mesa' => 'inactivo',
        ]);

        Mesa::create([
            'codigo' => "mesa-4",
            'estado_mesa' => "disponible",
            'descripcion' => "MESA DIGIXPOKER 4",
            'max_jugadores' => 9,
            'min_apuesta' => 10,
            // 'estado_mesa' => 'inactivo',
        ]);

        Mesa::create([
            'codigo' => "mesa-5",
            'estado_mesa' => "disponible",
            'descripcion' => "MESA DIGIXPOKER 5",
            'max_jugadores' => 9,
            'min_apuesta' => 10,
            // 'estado_mesa' => 'inactivo',
        ]);

        Mesa::create([
            'codigo' => "mesa-6",
            'estado_mesa' => "disponible",
            'descripcion' => "MESA DIGIXPOKER 6",
            'max_jugadores' => 9,
            'min_apuesta' => 10,
            // 'estado_mesa' => 'inactivo',
        ]);

        Mesa::create([
            'codigo' => "mesa-7",
            'estado_mesa' => "disponible",
            'descripcion' => "MESA DIGIXPOKER 7",
            'max_jugadores' => 9,
            'min_apuesta' => 10,
            // 'estado_mesa' => 'inactivo',
        ]);

        Mesa::create([
            'codigo' => "mesa-8",
            'estado_mesa' => "disponible",
            'descripcion' => "MESA DIGIXPOKER 8",
            'max_jugadores' => 9,
            'min_apuesta' => 10,
            // 'estado_mesa' => 'inactivo',
        ]);

        Mesa::create([
            'codigo' => "mesa-9",
            'estado_mesa' => "disponible",
            'descripcion' => "MESA DIGIXPOKER 9",
            'max_jugadores' => 9,
            'min_apuesta' => 10,
            // 'estado_mesa' => 'inactivo',
        ]);

        Mesa::create([
            'codigo' => "mesa-10",
            'estado_mesa' => "disponible",
            'descripcion' => "MESA DIGIXPOKER 10",
            'max_jugadores' => 9,
            'min_apuesta' => 10,
            // 'estado_mesa' => 'inactivo',
        ]);


    }
}
