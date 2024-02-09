<?php

namespace App\Http\Controllers;

use App\Events\PartidaStart;
use App\Events\SalaListaUpdated;
use App\Events\PartidaStatusChanged;
use App\Models\Cartas;
use App\Models\Partida;
use App\Models\Sala;
use App\Models\Silla;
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

    public function getSala(Request $request){
        $sala = Sala::where('codigo', $request->get('codigo'))->first();
        return response()->json(['sala' => $sala]);
    }

    public function ingresarSala(Request $request){

        $usuario = User::find($request->get('user_id'));
        $salaId = $request->get('sala_id');

        $sala = Sala::find($salaId);
        $usuariosSala = $sala->sillas->where('estado','ocupada')->count();
        $salaCapacidad = $sala->capacidad;

        if($usuariosSala == $salaCapacidad){
            return response()->json(['message' => 'sala-llena']);
        }

        if(!$sala->sillas->contains($usuario->silla)){
            $sala->jugadores = $sala->jugadores + 1;
            $sala->save();
            ////asignar la silla
            $silla = $sala->sillas->where('estado','vacia')->first();
            $silla->user_id = $usuario->id;
            $silla->estado = 'ocupada';
            $silla->save();

        }

        if($sala->sillas->where('estado','ocupada')->count() == $sala->capacidad){
            //disparar evento para indicar que inicie el juego
            $sala->estado = 'llena';
            $sala->save();
            event(new PartidaStatusChanged($sala));
        }

        event(new SalaListaUpdated());

        return response()->json(['message' => 'ingreso-exitoso']);
    }

    public function getCartas(Request $request){
        $cartas = Cartas::all();

        return response()->json(['cartas' => $cartas]);
    }

    public function iniciarJuego(Request $request){

        $sala = Sala::where("codigo", $request->get('codigo'))->first();
        $sala->jugadores_listos = $sala->jugadores_listos + 1;
        $sala->save();
        if($sala->jugadores_listos == $sala->capacidad){
            $this->comenzarPartida($sala->codigo);
        }

        return response()->json(['message' => 'jugador confirmado']);
    }

    public function comenzarPartida(String $codigoSala){

        $sala  = Sala::where('codigo',$codigoSala)->first();
        //$sala = Sala::where("codigo", "sala-1")->first();
        //crear la partida
        $partida =Partida::create(
            [
                'estado' => 'en_proceso',
                'descripcion' => 'Partida de la sala '.$sala->descripcion,
                'sala_id' => $sala->id,
                'monto' => 0,
            ]);

        ////obtener jugadores de la sala
        $jugadores = $sala->sillas->where('estado','ocupada')->pluck('user_id');
        ////asignar jugadores a la partida
        $partida->users()->attach($jugadores);

        ///obteniendo cartas aleatorias
        $cartas = Cartas::all();
        $cartasRevueltas=$cartas->shuffle();

        /////obteniendo los jugadores de la partida
        $jugadores=  $partida->users;

        //// obteniendo la cantidad de jugadores en la partida
        $cantidadJugadores = $jugadores->count();

        ///sacando las cartas iniciales acorde a la cantidad de jugadores
        $aux=$cartasRevueltas->random($cantidadJugadores*2);

        ///guardar las cartas que salieron para que no vuelvan a salir
        $partida->cartas()->attach($aux);
        /////////////asignar cartas iniciales a cada jugador
        $jugadores->each(function($jugador) use ($aux){
            $jugador["cartas"]=$aux->take(2);
            $aux->splice(0,2);
        });
        $jugadoresMax=$jugadores;
        ////disparar el evento pa iniciar el ljuego devolviendo las dos cartas

       /// return response()->json(['jugadores' => $jugadores]);
        event(new PartidaStart($sala,$jugadoresMax));

    }


}
