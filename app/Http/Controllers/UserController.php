<?php

namespace App\Http\Controllers;

use App\Events\PartidaStatusChanged;
use App\Models\Cartas;
use App\Models\Partida;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function getUser(Request $request){
        $userName = $request->get('username');
        $usuario = User::where('username', $userName)->first();

        if($usuario == null){
            return response()->json(['usuario' => 'usuario-no-encontrado']);
        }

        return response()->json(['usuario' => $usuario->username, 'id' => $usuario->id]);
    }

    public function getPartidas(Request $request){
       $partidas = Partida::where('estado', 'disponible')->get();
        return response()->json(['partidas' => $partidas]);
    }

    public function ingresarSala(Request $request){

        $partidaId = $request->get('partida_id');
        $partida = Partida::find($partidaId);


        if($partida->users->contains($request->get('user_id'))){
            return response()->json(['message' => 'ya-esta']);
            //disparar evento para indicar que ingresó un nuevo jugador

        }
        if($partida->users->count() == 2){
            return response()->json(['message' => 'sala-llena']);
        }

        $user = User::find($request->get('user_id'));
        $partida->jugadores = $partida->jugadores + 1;

        $partida->save();

        $partida->users()->attach($user->id);

        //disparar evento para indicar que ingresó un nuevo jugador
          event(new PartidaStatusChanged($partida));


        return response()->json(['message' => 'ingreso-exitoso']);
    }

    public function getCartas(Request $request){
        $cartas = Cartas::all();


        return response()->json(['cartas' => $cartas]);
    }

    public function getCartasPartida(){


       // $partidaId = $request->get('partida_id');
        //$partida = Partida::find($partidaId);
        //$partida->users;

        ///obteniendo cartas aleatorias

        $cartas = Cartas::all();
        $cartasRevueltas=$cartas->shuffle();

        $aux=$cartasRevueltas->random(5);

        return $aux;
    }


}
