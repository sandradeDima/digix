<?php

namespace Database\Seeders;

use App\Models\Partida;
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

        Partida::create([
            'codigo' => "partida-1",
            'estado' => "disponible",
            'descripcion' => "MESA DIGIXPOKER 1",
            'jugadores' => 0,
            'capacidad' => 5,
        ]);
        Partida::create([
            'codigo' => "partida-2",
            'estado' => "disponible",
            'descripcion' => "MESA DIGIXPOKER 2",
            'jugadores' => 0,
            'capacidad' => 5,
        ]);
        Partida::create([
            'codigo' => "partida-3",
            'estado' => "disponible",
            'descripcion' => "MESA DIGIXPOKER 3",
            'jugadores' => 0,
            'capacidad' => 5,
        ]);
        Partida::create([
            'codigo' => "partida-4",
            'estado' => "disponible",
            'descripcion' => "MESA DIGIXPOKER 4",
            'jugadores' => 0,
            'capacidad' => 5,
        ]);
        Partida::create([
            'codigo' => "partida-5",
            'estado' => "disponible",
            'descripcion' => "MESA DIGIXPOKER 5",
            'jugadores' => 0,
            'capacidad' => 5,
        ]);
        Partida::create([
            'codigo' => "partida-6",
            'estado' => "disponible",
            'descripcion' => "MESA DIGIXPOKER 6",
            'jugadores' => 0,
            'capacidad' => 5,
        ]);
        Partida::create([
            'codigo' => "partida-7",
            'estado' => "disponible",
            'descripcion' => "MESA DIGIXPOKER 7",
            'jugadores' => 0,
            'capacidad' => 5,
        ]);
        Partida::create([
            'codigo' => "partida-8",
            'estado' => "disponible",
            'descripcion' => "MESA DIGIXPOKER 8",
            'jugadores' => 0,
            'capacidad' => 5,
        ]);
        Partida::create([
            'codigo' => "partida-9",
            'estado' => "disponible",
            'descripcion' => "MESA DIGIXPOKER 9",
            'jugadores' => 0,
            'capacidad' => 5,
        ]);
        Partida::create([
            'codigo' => "partida-10",
            'estado' => "disponible",
            'descripcion' => "MESA DIGIXPOKER 10",
            'jugadores' => 0,
            'capacidad' => 5,
        ]);

    }
}
