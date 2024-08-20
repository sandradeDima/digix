<?php

namespace App\Http\Controllers\Admin;

use App\Repositories\MesaRepository;
use App\Repositories\DispositivoRepository;
use App\Repositories\SillaRepository;

use App\Models\JugadoresPartida;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class PartidaController extends Controller
{
    private $mesaRepository, $dispositivoRepository,$sillaRepository;
    public function __construct(MesaRepository $mesaRepository, 
                                DispositivoRepository $dispositivoRepository, 
                                SillaRepository $sillaRepository)
    {
        $this->middleware('auth:sanctum');
        $this->middleware('admin');
        $this->mesaRepository = $mesaRepository;
        $this->dispositivoRepository= $dispositivoRepository;
        $this->sillaRepository= $sillaRepository;
    
    }

    //

    public function iniciar_partida(Request $request){

    }

    public function create_jugadores_partida(Request $request){

        $mesa_id=1;
        $silla= 1;

        try {
            $item= new JugadoresPartida();
            $item->cantidad_ficha_jugador = $request->cantidad_ficha_jugador;
            $item->posicion_jugador_en_silla = $request->posicion_jugador_en_silla;
            $item->is_small_blind = $request->is_small_blind;
            $item->is_big_blind = $request->is_big_blind;
            $item->monto_apuesta = $request->monto_apuesta;
            $item->partida_id = $request->partida_id;
            $item->user_id = $request->user_id;
            $item->save();
            
        } catch (\Throwable $th) {
            return response()->json([
                'estatus'=>'error',
                'code'=>500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
       
    }

    public function messageError($cod_error,$message){
        return response()->json([
            'status' => 'errors',
            'code'=>$cod_error,
            'message' => $message,
            'data' => null,
        ], $cod_error);
    }
}
