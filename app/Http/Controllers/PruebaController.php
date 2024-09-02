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

Use App\Models\Cartas;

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

        $count_jugadores = $this->jugadoresPartidaRepository->count_jugadores_partida(29);
        $cartas_repartidas= Cartas::repartirCartasAJugadores($count_jugadores);
        
        // $arr_cartas=  $cartas_repartidas['jugadorManos'];
        // for ($i=0; $i < count($arr_cartas) ; $i++) {
        //     arr_cartas 
        //     for ($i=0; $i < ; $i++) { 
                
        //     }
        // }

        

        $cartas_restantes= $cartas_repartidas['cartasRestantes'];

        $cartas_comunitarias= Cartas::repartirCartasComunitarias($cartas_restantes);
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

}
