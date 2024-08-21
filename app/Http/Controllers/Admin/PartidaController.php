<?php

namespace App\Http\Controllers\Admin;

use App\Repositories\MesaRepository;
use App\Repositories\DispositivoRepository;
use App\Repositories\SillaRepository;

use App\Models\JugadoresPartida;
use App\Http\Controllers\Controller;
use App\Models\UserDispositivo;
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
        $partida_id=null;
        $mesa_id=1;

        $m_sillas= $this->sillaRepository->get_sillas_para_ubicar_user_mesa($mesa_id);
        foreach ($m_sillas as $key=> $item_s) {
            $m_user = UserDispositivo::getConectedDeviceUser($item_s->dispositivo_id);
            if($m_user){
                $item= new JugadoresPartida();
                $item->cantidad_ficha_jugador = 0;
                $item->posicion_jugador_en_silla = $item_s->orden;
                $item->is_small_blind = false;
                $item->is_big_blind = false;
                $item->monto_apuesta = 0;
                $item->partida_id = $partida_id;
                $item->user_id = $m_user->id;
                $item->save();


            }
         
        }

       
    }
    public function asignar_roles($id_jp,$id_mesa){
        // get_jugadores_partida
        $sillas= $this->sillaRepository->get_sillas_para_signar_rol_mesa(1);
       // return $sillas;
        foreach ($sillas as $key=> $item_s) {
            if($key==0){
                //small_blind
                $item_jp= JugadoresPartida::find($id_jp);
                $item_jp->is_small_blind= true;
                $item_jp->update();

                $item_s->es_asignado_rol='si';
                $item_s->update();
            }
            if($key==1){
                //big_blind
                $item_jp= JugadoresPartida::find($id_jp);
                $item_jp->is_big_blind= true;
                $item_jp->update();

                $item_s->es_asignado_rol='si';
                $item_s->update();
                return $item_s ;   
            }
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
