<?php

namespace App\Http\Controllers;

use App\Events\SalaListaUpdated;
use App\Events\PartidaStatusChanged;
use App\Models\Cartas;
use App\Models\Partida;
use App\Models\Sala;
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

    public function getSalas(Request $request){
       $salas = Sala::all();
        return response()->json(['salas' => $salas]);
    }

    public function ingresarSala(Request $request){

        $salaId = $request->get('sala_id');
        $sala = Sala::find($salaId);
        $usuariosPartida = $sala->users->count();
        $salaCapacidad = $sala->capacidad;

        if($usuariosPartida == $salaCapacidad){
            return response()->json(['message' => 'sala-llena']);
        }

        if(!$sala->users->contains($request->get('user_id'))){

            $user = User::find($request->get('user_id'));
            $sala->jugadores = $sala->jugadores + 1;
            $sala->save();
            $sala->users()->attach($user->id);


        }

        if($sala->users->count() == $sala->capacidad){
            //disparar evento para indicar que inicie el juego
            $sala->estado = 'iniciada';
            $sala->save();

            ////comenzar el juego entregando las primeras a cartas a cada usuario
            event(new PartidaStatusChanged($sala));
        }

        event(new SalaListaUpdated());
        return response()->json(['message' => 'ingreso-exitoso']);
    }

    public function getCartas(Request $request){
        $cartas = Cartas::all();


        return response()->json(['cartas' => $cartas]);
    }

    public function getCartasPartida(){
        //dolo para probar desde el navegador
        $partida = Partida::find(1);

        ///obteniendo cartas aleatorias
        $cartas = Cartas::all();
        $cartasRevueltas=$cartas->shuffle();

        /////obteniendo los jugadores de la partida
        $jugadores=  $partida->users;

        //// obteniendo la cantidad de jugadores en la partida
        $cantidadJugadores = $jugadores->count();

        ///sacando las cartas iniciales acorde a la cantidad de jugadores
        $aux=$cartasRevueltas->random($cantidadJugadores*2);
        /////////////asignar cartas iniciales a cada jugador
        $jugadores->each(function($jugador) use ($aux){
            $jugador["cartas"]=$aux->take(2);
            $aux->splice(0,2);
        });
        ///////////// asignar el botón y las ciegas


        return $aux;
    }


}
