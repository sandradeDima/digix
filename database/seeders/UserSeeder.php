<?php

namespace Database\Seeders;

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
            'name'=>"player 1",
            'username'=>"player1",
            'email'=>"player1@player.com",
            'password'=>Hash::make("player1"),
            ]);

        User::create([
                'name'=>"player 2",
                'username'=>"player2",
                'email'=>"player2@player.com",
                'password'=>Hash::make("player2"),
            ]
        );
    }
}
