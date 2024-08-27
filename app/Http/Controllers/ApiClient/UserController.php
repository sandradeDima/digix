<?php

namespace App\Http\Controllers\ApiClient;

use App\Http\Controllers\Controller;
use App\Models\PartidaCartas;
use Illuminate\Http\Request;
use App\Events\IgualarApuestaJugador;
use App\Events\PartidaStart;
use App\Events\PasarTurnoJugador;
use App\Events\SalaListaUpdated;
use App\Events\PartidaStatusChanged;
use App\Models\Cartas;
use App\Models\Partida;
use App\Models\Mesa;
use App\Models\Silla;
use App\Models\User;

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

    public function getMesas(Request $request){
       $salas = Mesa::all();
        return response()->json(['salas' => $salas]);
    }

    public function get_cartas_partida_jugador(Request $request){

        $partidas_cartas=PartidaCartas::with('carta')->where('user_id','=',$request->user_id)->get();
        return response()->json(['cartas' => $partidas_cartas]);
    }
    public function get_ganador(Request $request){

        $partidas_cartas=PartidaCartas::with('carta')->where('user_id','=',$request->user_id)->get();
        return response()->json(['cartas' => $partidas_cartas]);
    }

    public function getSala(Request $request){
        $sala = Mesa::where('codigo', $request->get('codigo'))->first();

        if($sala->sillas->where('estado','ocupada')->count() == $sala->capacidad){
            //disparar evento para indicar que inicie el juego

            event(new PartidaStatusChanged($sala));
        }

        return response()->json(['sala' => $sala]);
    }

    public function ingresarSala(Request $request){

        $usuario = User::find($request->get('user_id'));
        $salaId = $request->get('sala_id');

        $sala = Mesa::find($salaId);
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
            //event(new PartidaStatusChanged($sala));
        }

        event(new SalaListaUpdated());

        return response()->json(['message' => 'ingreso-exitoso']);
    }


    public function declararGanadorRival(Request $request){

        $pozo = $request->get('pozo');
        $jugadorId = $request->get('jugador_id');

        ////disparar evento declarar ganador

    }

    public function pasarTurno(Request $request){
        $sala = Mesa::where("codigo", $request->get('codigo'))->first();
        event(new PasarTurnoJugador($sala));

    }

    public function igualarApuesta(Request $request){
        $sala = Mesa::where("codigo", $request->get('codigo'))->first();
        //$sala = Sala::where("id", "1")->first();

        $pozo = $request->get('pozo');
        $apuestaGeneral = $request->get('apuesta_general');
        $cantidadCartasMesa= $request->get("cartas");

        $partida = Partida::where('sala_id', $sala->id)->first();
        $cartasPartida = $partida->cartas;
        $cartas = Cartas::all();
        $cartasRevueltas=$cartas->shuffle();

        $noRepetidas=$cartasRevueltas->diff($cartasPartida);

        $sacadas=[];
        if($cantidadCartasMesa==0){
            $aux = $noRepetidas->random(3);
            $partida->cartas()->attach($aux);
            $sacadas= $aux;
        }
        if($cantidadCartasMesa==3){
            ///estamos en el flop
            $aux = $noRepetidas->random(1);
            $partida->cartas()->attach($aux);
            $sacadas= $aux;
        }
        if($cantidadCartasMesa===4){
            ///estamos en el turn
            $aux = $noRepetidas->random(1);
            $partida->cartas()->attach($aux);
            $sacadas= $aux;
        }
        if($cantidadCartasMesa===5){
            ///estamos en el river ya no se sacan cartas colocar logica para definir ganador

        }


        event(new IgualarApuestaJugador($sala,$pozo,$apuestaGeneral,$sacadas));
        //////disparar evento de igualar apuesta




    }

    public function getCartas(Request $request){
        $cartas = Cartas::all();

        return response()->json(['cartas' => $cartas]);
    }

    public function iniciarJuego(Request $request){

        $sala = Mesa::where("codigo", $request->get('codigo'))->first();
        $sala->jugadores_listos = $sala->jugadores_listos + 1;
        $sala->save();
        if($sala->jugadores_listos == $sala->capacidad){
            $this->comenzarPartida($sala->codigo);
        }

        return response()->json(['message' => 'jugador confirmado']);
    }

    public function comenzarPartida(){

        //$sala  = Sala::where('codigo',$codigoSala)->first();
        $sala = Mesa::where("codigo", "sala-1")->first();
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



        ////disparar el evento pa iniciar el ljuego devolviendo las dos cartas

        //return response()->json(['jugadores' => $jugadoresMax]);
        event(new PartidaStart($sala,$partida));

    }
}
