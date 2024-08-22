<?php

namespace App\Http\Controllers\Admin;

use App\Repositories\MesaRepository;
use App\Repositories\DispositivoRepository;
use App\Repositories\SillaRepository;

use App\Models\JugadoresPartida;
use App\Http\Controllers\Controller;
use App\Models\UserDispositivo;
use App\Repositories\JugadoresPartidaRepository;
use Illuminate\Http\Request;

class PartidaController extends Controller
{
    private $mesaRepository, $dispositivoRepository,$sillaRepository,$jugadoresPartidaRepository;
    public function __construct(MesaRepository $mesaRepository, 
                                DispositivoRepository $dispositivoRepository, 
                                SillaRepository $sillaRepository,
                                JugadoresPartidaRepository $jugadoresPartidaRepository
                                )
    {
        $this->middleware('auth:sanctum');
        $this->middleware('admin');
        $this->mesaRepository = $mesaRepository;
        $this->dispositivoRepository= $dispositivoRepository;
        $this->sillaRepository= $sillaRepository;
        $this->jugadoresPartidaRepository= $jugadoresPartidaRepository;
    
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
    public function asignar_roles($partida_id,$mesa_id){
        $sillas= $this->sillaRepository->get_sillas_para_asignar_rol_mesa($mesa_id);

        $jugadores = $this->jugadoresPartidaRepository->get_jugadores_partida($partida_id);
        $jp_dealer = $this->jugadoresPartidaRepository->find_jugador_dealer($partida_id);

        
        if(!empty($jugadores)) {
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

            foreach ($jugadores as $key=> $item_jp){
                if($item_jp->is_dealer){
                   // $item_jp= $this->jugadoresPartidaRepository->find_jugador_partida($partida_id,$item_jp->id);
                    $item_jp->is_dealer= false;
                    $item_jp->update();
                }
            } 
        }

        if (!empty($sillas)) {
            if(count($sillas)==2){
                foreach ($sillas as $key=> $item_s) {
                    if($key==0){
                        //dealer y small_blind
                        $item_jp= $this->jugadoresPartidaRepository->find_jugador_partida($partida_id,$item_s->orden);
                        $item_jp->is_dealer= true;
                        $item_jp->is_small_blind= true;
                        $item_jp->update();
                        $item_s->es_asignado_rol='si';
                        $item_s->update();
                    }
                    if($key==1){
                        //big_blind
                        $item_jp= $this->jugadoresPartidaRepository->find_jugador_partida($partida_id,$item_s->orden);
                        $item_jp->is_big_blind= true;
                        $item_jp->update();
                    }
        
                }

            }else if(count($sillas) >=3){
                foreach ($sillas as $key=> $item_s) {
                    if($key==0){
                        //small_blind
                        $item_jp= $this->jugadoresPartidaRepository->find_jugador_partida($partida_id,$item_s->orden);
                        $item_jp->is_dealer= true;
                        $item_jp->update();
                        $item_s->es_asignado_rol='si';
                        $item_s->update();
                    }
                    if($key==1){
                        //big_blind
                        $item_jp= $this->jugadoresPartidaRepository->find_jugador_partida($partida_id,$item_s->orden);
                        $item_jp->is_small_blind= true;
                        $item_jp->update();
        
                        // $item_s->update();
                    }
                    if($key==2){
                        //big_blind
                        $item_jp= $this->jugadoresPartidaRepository->find_jugador_partida($partida_id,$item_s->orden);
                        $item_jp->is_big_blind= true;
                        $item_jp->update();
        
                        /*
                        $item_s->es_asignado_rol='si';
                        $item_s->update();
                         */
                    }
                }
            }


        }
       
    }
    public function limpiar_roles_asignados($partida_id,$mesa_id){
        $sillas= $this->sillaRepository->get_sillas_para_asignar_rol_mesa($mesa_id);
        foreach ($sillas as $key=> $item_s) {
                $item_s->es_asignado_rol='no';
                $item_s->update();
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
