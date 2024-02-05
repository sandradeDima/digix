<?php

namespace App\Http\Controllers;

use App\Models\Partida;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function getUser(Request $request){
        $userName = $request->get('username');
        $usuario = User::where('username', $userName)->first();
        return response()->json(['usuario' => $usuario]);
    }

    public function getPartidas(Request $request){
       $partidas = Partida::where('estado', 'disponible')->get();
        return response()->json(['partidas' => $partidas]);
    }

    public function ingresarSala(Request $request){
        $partidaId = $request->get('partida_id');
        $partida = Partida::find($partidaId);

        if($partida->users->count() == 2){
            return response()->json(['message' => 'La sala ya está llena']);
        }
        if($partida->users->contains($request->get('user_id'))){
            return response()->json(['message' => 'El usuario ya está en la sala']);
        }

        $user = User::find($request->get('user_id'));
        $partida->jugadores = $partida->jugadores + 1;
        $partida->save();

        $partida->users()->attach($user->id);

        //disparar evento para indicar que ingresó un nuevo jugador

        return response()->json(['message' => 'El usuario ingresó a la sala']);
    }


}
