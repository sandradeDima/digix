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

class PruebaController extends Controller
{
    private $mesaRepository, $dispositivoRepository,$sillaRepository,$jugadoresPartidaRepository;
    public function __construct(MesaRepository $mesaRepository, 
    DispositivoRepository $dispositivoRepository, 
    SillaRepository $sillaRepository,
    JugadoresPartidaRepository $jugadoresPartidaRepository
    )
    {
        // $this->middleware('auth:sanctum');
        // $this->middleware('admin');
        $this->mesaRepository = $mesaRepository;
        $this->dispositivoRepository= $dispositivoRepository;
        $this->sillaRepository= $sillaRepository;
        $this->jugadoresPartidaRepository= $jugadoresPartidaRepository;
    
    }
    public function index(){
        $jugadores = $this->jugadoresPartidaRepository->get_jugadores_partida($partida_id);
        $jp_dealer = $this->jugadoresPartidaRepository->find_jugador_dealer($partida_id);

        return $jugadores;

            for ($i=0; $i < count($jugadores) ; $i++) { 
                $item_jp= $jugadores[$i];
                if($item_jp->is_dealer){
                    $nuevoDealer= $jugadores[$i + 1];
                    $nuevoDealer->is_dealer=true;
                    $nuevoDealer->update();

                    $item_jp->is_dealer= false;
                    $item_jp->update();
                    $i++;
                } 
            }
        
        
    }

}
