<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Repositories\MesaRepository;
use App\Repositories\DispositivoRepository;
use App\Repositories\SillaRepository;
use Inertia\Inertia;
use App\Models\Mesa;
use App\Models\Dispositivo;
use App\Models\User;
use App\Http\Requests\MesaRequest;
use App\Models\UserDispositivo;
use Illuminate\Support\Str;
use App\Repositories\JugadoresPartidaRepository;
use App\Repositories\PartidaRepository;

use App\Models\Cartas;
use App\Models\PartidaCartas;
use App\Models\Ronda;
use PhpParser\Node\Expr\Cast\Object_;

class PruebaController extends Controller
{
    private $mesaRepository, $dispositivoRepository,$sillaRepository,
    $jugadoresPartidaRepository,$partidaRepository;
    public function __construct(MesaRepository $mesaRepository, 
    DispositivoRepository $dispositivoRepository, 
    SillaRepository $sillaRepository,
    JugadoresPartidaRepository $jugadoresPartidaRepository,
    PartidaRepository $partidaRepository
    
    )
    {
        // $this->middleware('auth:sanctum');
        // $this->middleware('admin');
        $this->mesaRepository = $mesaRepository;
        $this->dispositivoRepository= $dispositivoRepository;
        $this->sillaRepository= $sillaRepository;
        $this->jugadoresPartidaRepository= $jugadoresPartidaRepository;
        $this->partidaRepository = $partidaRepository;
        
    
    }
    public function index(){
        /*
        $user=User::where('email','=','player1@player.com')->withSum('saldo as saldo','saldo')
    
        ->first();
        return $user;
        */

        //$jugadores = $this->jugadoresPartidaRepository->get_jugadores_partida(13);
      //  $totalPartidas= $this->partidaRepository->get_partidas_activo_en_mesa(1);

       // $carta_barajada= Cartas::barajar();
        $partidaId=2;
        $count_jugadores = $this->jugadoresPartidaRepository->count_jugadores_partida($partidaId);
        $jugadores = $this->jugadoresPartidaRepository->get_jugadores_partida($partidaId);
       // return $jugadores;
        $cartas_repartidas= Cartas::repartirCartasAJugadores($count_jugadores);
        
        $arr_cartas=  $cartas_repartidas['jugadorManos'];
        $cartas_restantes= $cartas_repartidas['cartasRestantes'];
        $cartas_comunitarias= Cartas::repartirCartasComunitarias($cartas_restantes);
       // return $cartas_comunitarias->flop;
        $cartasFlop= $cartas_comunitarias['flop'];
        $cartasTurn= $cartas_comunitarias['turn'];
        $cartasRiver= $cartas_comunitarias['river'];
        $cartasComunitarias= $cartas_comunitarias['comunitarias'];

        return $cartasComunitarias;
        $cartas_preflop = [];
        $cartas_flop = [];
        $cartas_turn = [];
        $cartas_river = [];

        //se asigna 2  cartas a cada jugador
        for ($i=0; $i < count($arr_cartas) ; $i++) {
            $cartas= $arr_cartas[$i];
            $jugador= $jugadores[$i];
            foreach ($cartas as $key => $carta) {
                $partida_carta=new PartidaCartas();
                $partida_carta->carta_id=   $carta['id'];
                $partida_carta->user_id=    $jugador->user_id;
                $partida_carta->partida_id= $jugador->partida_id;
                $partida_carta->save();
                array_push($cartas_preflop, (object)['id'=>$carta['id'],'valor'=>$carta['valor'],'palo'=>$carta['palo']]);
            }
        }
  
        $cartas_flop = $this->cargarCartas($cartasFlop);
        $cartas_turn = $this->cargarCartas($cartasTurn);
        $cartas_river = $this->cargarCartas($cartasRiver);

        $this->crear_rondas($partidaId,'preflop',1,$cartas_preflop);
        $this->crear_rondas($partidaId,'flop',2,$cartas_flop);
        $this->crear_rondas($partidaId,'turn',3,$cartas_turn);
        $this->crear_rondas($partidaId,'river',4,$cartas_river);
        return 'muy bien';

        
      //  return $cartas_comunitarias;
        return response()->json([
            $cartas_comunitarias
        ]);

       // return $totalPartidas;
        if($totalPartidas>=1 && !empty($jugadores)){

            // for ($partida = 0; $partida < $totalPartidas; $partida++) {
            //     if($partida == ($totalPartidas-1)){
            //         $numJugadores = count($jugadores);
            //         $dealerIndex = $partida % $numJugadores;
            //         $smallBlindIndex = ($dealerIndex + 1) % $numJugadores;
            //         $bigBlindIndex = ($dealerIndex + 2) % $numJugadores;
                
            //         $dealer = $jugadores[$dealerIndex];
            //         $smallBlind = $jugadores[$smallBlindIndex];
            //         $bigBlind = $jugadores[$bigBlindIndex];

            //         $dealer->is_dealer=true;
            //         $dealer->update();

            //         $smallBlind->is_small_blind=true;
            //         $smallBlind->update();

            //         $bigBlind->is_big_blind= true;
            //         $bigBlind->update();
            //     }
            // }
        }
       return $jugadores;


        
    }
    public function cargarCartas($cartas){
        $carta_ronda=[];
        foreach ($cartas as $key => $carta) {
            $id   =   $carta['id'];
            $valor =    $carta['valor'];
            $palo=      $carta['palo'];
            array_push($carta_ronda, (object)['id'=>$id,'valor'=>$valor,'palo'=>$palo]);
        }
        return $carta_ronda;
    }
    public function crear_rondas( $partida_id,$name_ronda,$nro_ronda,$cartas_comunitarias){

        $ronda=new Ronda();
        $ronda->nombre=$name_ronda;
        $ronda->nro_ronda=$nro_ronda;
        if($nro_ronda>1){
            $ronda->estado_ronda='pendiente';
        }
        $ronda->cartas_comunitarias=json_encode($cartas_comunitarias);
        $ronda->partida_id=$partida_id;
        $ronda->save();
    }


}
