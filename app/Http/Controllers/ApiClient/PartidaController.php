<?php

namespace App\Http\Controllers\ApiClient;

use App\Models\User;
use App\Models\Ronda;
use App\Http\Controllers\Controller;
use App\Models\ApuestaEnRonda;
use Illuminate\Http\Request;
use App\Repositories\CartasRepository;
use App\Repositories\MesaRepository;
use App\Repositories\DispositivoRepository;
use App\Repositories\SillaRepository;

use App\Models\JugadoresPartida;
use App\Models\UserDispositivo;
use App\Repositories\JugadoresPartidaRepository;
use App\Repositories\PartidaRepository;
use Illuminate\Support\Facades\DB;

class PartidaController extends Controller
{
    private $mesaRepository, $dispositivoRepository,$sillaRepository,$jugadoresPartidaRepository,$partidaRepository,$cartasRepository;
    public function __construct(MesaRepository $mesaRepository,
                                DispositivoRepository $dispositivoRepository,
                                SillaRepository $sillaRepository,
                                JugadoresPartidaRepository $jugadoresPartidaRepository,
                                PartidaRepository $partidaRepository,
                                CartasRepository $cartasRepository
                                )

    {
        $this->middleware('auth:api');
        $this->mesaRepository = $mesaRepository;
        $this->dispositivoRepository= $dispositivoRepository;
        $this->sillaRepository= $sillaRepository;
        $this->cartasRepository= $cartasRepository;

        $this->jugadoresPartidaRepository= $jugadoresPartidaRepository;
        $this->partidaRepository = $partidaRepository;

    }

    public function get_partida_mesa(Request $request){
        try {
            $mesa= $this->mesaRepository->first_codigo('codigo',$request->codigo_mesa);
            $partida= $this->partidaRepository->get_partida_mesa_jugadores($mesa->id);
            
            return response()->json([
                'status' => 'success',
                'code'=>200,
                'message' => 'Datos recuperado exitosamente!',
                'data' => $partida,
            ], 200);


        }  catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'code'=>500,
                'message' => 'An error occurred',
                'errors' => $e->getMessage()
            ], 500);
        }
     
    }
    public function apostar_ficha_en_partida_obligatoria(Request $request){
      
        try {
            

            $user_id= $request->user()->id;
            $user_saldo= User::get_saldo_user($user_id);
            $saldo=$user_saldo->saldo_sum_saldo;
            $monto_apuesta= $request->valor_ficha;
            if($monto_apuesta % 5 !== 0) {
                return $this->messageErrorOrSuccess('errors',403,'La apuesta debe ser un múltiplo de 5.',null);
            }

            if(!is_null($saldo) && $saldo >= $monto_apuesta){
                
                $partida_id= $request->partida_id;
                $role_sm_blind_user= $this->jugadoresPartidaRepository->get_is_small_blind($partida_id,$user_id);
                $role_big_blind_user= $this->jugadoresPartidaRepository->get_is_big_blind($partida_id,$user_id);

                if(!empty($role_sm_blind_user)){
                    $role_sm_blind_user->monto_apuesta= $monto_apuesta;
                    $role_sm_blind_user->update();
                    return $this->messageErrorOrSuccess('success',200,'El registro se realizó correctamente',$role_sm_blind_user);
                }else if(!empty($role_big_blind_user)){
                    $small= $this->jugadoresPartidaRepository->first_is_small_blind($partida_id);
                    $verify= $this->jugadoresPartidaRepository->verify_apuesta_small_blind($partida_id);
                    if(!empty($small) && $verify){
                        $monto_sm= $small->monto_apuesta*2;
                        if($monto_apuesta == $monto_sm){
                            $role_big_blind_user->monto_apuesta= $monto_apuesta;
                            $role_big_blind_user->update();
                            return $this->messageErrorOrSuccess('success',200,'El registro se realizó correctamente',$role_big_blind_user);
                        }else{
                            return $this->messageErrorOrSuccess('errors',403,'El monto apostado no corresponde al mínimo',null);
                        }
                    }else{
                        return $this->messageErrorOrSuccess('errors',403,'El jugador con rol de small blind debe realizar inicialmente la apuesta.',null);
                    }
                }else{
                    return $this->messageErrorOrSuccess('errors',403,'Permiso denegado para realizar apuestas, debe cumplir las reglas del juego',null);
                }
            
            }else{
                return $this->messageErrorOrSuccess('errors',403,'Saldo insuficiente, debe cargar saldo a su cuenta.',null);
            }
            
        } catch (\Throwable $th) {
            return response()->json([
                'status' => 'error',
                'code'=>500,
                'message' => 'An error occurred',
                'errors' => $th->getMessage()
            ], 500);
        } 
        
    }

    public function apostar_ficha_en_partida(Request $request){
        try {
            $user_id= $request->user()->id;
            $user_saldo= User::get_saldo_user($user_id);
            $saldo=$user_saldo->saldo_sum_saldo;
            $monto_apuesta= $request->valor_ficha;
            //return $monto_apuesta;
            if($monto_apuesta % 5 !== 0) {
                return $this->messageErrorOrSuccess('errors',403,'La apuesta debe ser un múltiplo de 5.',null);
            }
            if(!is_null($saldo) && $saldo >= $monto_apuesta){
                
                $partida_id= $request->partida_id;
                $accion_j= $request->accion_jugador;
                $ronda_id= $request->ronda_id;
    
                //verificar que ya apostaron smmal y big
                $role_sm_blind= $this->jugadoresPartidaRepository->verify_apuesta_small_blind($partida_id);
                $role_big_blind= $this->jugadoresPartidaRepository->verify_apuesta_big_blind($partida_id);

                if($role_sm_blind && $role_big_blind){
                    $big= $this->jugadoresPartidaRepository->first_is_big_blind($partida_id);
                    //$apuesta_mayor = ApuestaEnRonda::find_apuesta_mayor($ronda_id);
                    $item_max_apuesta = Ronda::find_apuesta_mayor_ronda($partida_id);
                    $apuesta_mayor= $item_max_apuesta->apuestas_en_rondas_max_monto;

                    $apuesta_mayor_en_curso=0;
                    if(!empty($apuesta_mayor)){
                        if($big->monto_apuesta > $apuesta_mayor){
                            $apuesta_mayor_en_curso= $big->monto_apuesta;
                        }else if($apuesta_mayor > $big->monto_apuesta){
                            $apuesta_mayor_en_curso= $apuesta_mayor;
                        }
                    }else{
                        $apuesta_mayor_en_curso= $big->monto_apuesta;
                    }

                    if(!empty($big)){
                        if($accion_j=='igualar'){
                            if($monto_apuesta == $apuesta_mayor_en_curso){
                                $model_r = new ApuestaEnRonda();
                                $model_r->monto= $monto_apuesta;
                                $model_r->accion_jugador= $request->accion_jugador;
                                $model_r->ronda_id= $ronda_id;
                                $model_r->user_id= $user_id;
                                $model_r->save(); 
                                return $this->messageErrorOrSuccess('success',200,'El registro se realizó correctamente',$model_r);
                                
                            }else{
                                return $this->messageErrorOrSuccess('errors',403,'El monto apostado no corresponde al mínimo de apuesta',null);
                            }
                        }else if($accion_j== 'pasar'){
                            $model_r = new ApuestaEnRonda();
                            $model_r->monto= 0;
                            $model_r->accion_jugador= 'pasar';
                            $model_r->ronda_id= $ronda_id;
                            $model_r->user_id= $user_id;
                            $model_r->save(); 
                            return $this->messageErrorOrSuccess('success',200,'El registro se realizó correctamente',$model_r);
                        
                        }else if($accion_j == 'subir'){
                            if($monto_apuesta > $apuesta_mayor_en_curso){
                                $model_r = new ApuestaEnRonda();
                                $model_r->monto= $monto_apuesta;
                                $model_r->accion_jugador= $request->accion_jugador;
                                $model_r->ronda_id= $ronda_id;
                                $model_r->user_id= $user_id;
                                $model_r->save(); 
                                return $this->messageErrorOrSuccess('success',200,'El registro se realizó correctamente',$model_r);
                                
                            }else{
                                return $this->messageErrorOrSuccess('errors',403,'El monto apostado no corresponde al mínimo de apuesta',null);
                            }
                        }else if($accion_j== 'retirarse'){
                            $model_r = new ApuestaEnRonda();
                            $model_r->monto= 0;
                            $model_r->accion_jugador= 'retirado';
                            $model_r->ronda_id= $ronda_id;
                            $model_r->user_id= $user_id;
                            $model_r->save(); 
                            return $this->messageErrorOrSuccess('success',200,'El registro se realizó correctamente',$model_r);
                        
                        } 
                    }
                }else{
                    return $this->messageErrorOrSuccess('error',403,'El small blind y big blind deben realizar apuestas inicialmente como indica la regla del juego',null);
                }
            }else{
                return $this->messageErrorOrSuccess('errors',403,'Saldo insuficiente, debe cargar saldo a su cuenta.',null);
            }
           
           

        } catch (\Throwable $th) {
            return response()->json([
                'status' => 'error',
                'code'=>500,
                'message' => 'An error occurred',
                'errors' => $th->getMessage()
            ], 500);
        }

       
            
    }
    public function messageErrorOrSuccess($status,$cod_error,$message,$data){
        return response()->json([
            'status' => $status,
            'code'=>$cod_error,
            'message' => $message,
            'data' => $data,
        ], $cod_error);
    }

}
