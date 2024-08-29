<?php

namespace App\Http\Controllers\ApiClient;

use App\Models\Ficha;
use App\Http\Controllers\Controller;
use App\Repositories\PartidaRepository;
use Illuminate\Http\Request;
use App\Repositories\FichaRepository;
use App\Repositories\SaldoRepository;
use App\Repositories\TransaccionRepository;
use Exception;

class FichaController extends Controller
{
    private $fichaRepository,$saldoRepository, $transaccionRepository,$partidaRepository;
    public function __construct(fichaRepository  $fichaRepository,SaldoRepository $saldoRepository ,TransaccionRepository $transaccionRepository, PartidaRepository $partidaRepository )
    {
        $this->fichaRepository = $fichaRepository;
        $this->saldoRepository = $saldoRepository;
        $this->transaccionRepository= $transaccionRepository;
        $this->partidaRepository= $partidaRepository;
    }
    public function get_saldo(){
        try {
            $user_id= auth()->user()->id;
            if($user_id){
                $saldo= $this->saldoRepository->get_saldo_user($user_id);
                return response()->json([
                    'status' => 'success',
                    'code'=>200,
                    'message' => 'Dato recuperado exitosamente!',
                    'data' => $saldo,
                ], 200);
            }
        } catch (\Throwable $th) {
            //throw $th;
            return response()->json([
                'estatus'=>'error',
                'code'=>500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }

        }

    public function get_fichas(){
    try {
        $user_id= auth()->user()->id;
        if($user_id){
            $fichas= $this->fichaRepository->get_ficha_user($user_id);
            return response()->json([
                'status' => 'success',
                'code'=>200,
                'message' => 'Dato recuperado exitosamente!',
                'data' => $fichas,
            ], 200);
        }
    } catch (\Throwable $th) {
        //throw $th;
        return response()->json([
            'estatus'=>'error',
            'code'=>500,
            'error' => 'Ocurrió un error',
            'message' => $th->getMessage()
        ], 500);
    }

    }
    public function create_ficha(Request $Request){
        try {

            $user_id = auth()->user()->id;
            $valor_ficha= $Request->valor_ficha;
            if($valor_ficha % 5 !== 0) {
                return $this->messageErrorOrSuccess('errors',200,'La apuesta debe ser un múltiplo de 5.',null);
            }

           // return 'valido';
            if($user_id){
                $saldo= $this->saldoRepository->get_saldo_user($user_id);
                if($saldo){
                    if($valor_ficha <= $saldo->saldo){
                        $model= new Ficha();
                        $model->valor=$valor_ficha;
                        $model->user_id= $user_id;
                        $model->save();

                        $saldo->saldo -= $valor_ficha;
                        $saldo->update();

                       $resp=  $this->transaccionRepository->registrar_transaccion($valor_ficha,'salida',$user_id);
                       if($resp){
                        return response()->json([
                            'status' => 'success',
                            'code'=>200,
                            'message' => 'Dato registrado exitosamente!',
                            'data' => $model,
                        ], 200);
                       }else{
                           return $this->messageError(500, $resp->message);
                       }

                    }else{
                       return  $this->messageError(403,'Se denegó el registro porque no cuenta con saldo suficiente.');
                    }

                }else{
                    return $this->messageError(403,'Se denegó el registro porque no cuenta con saldo.');
                }


            }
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

    public function get_ganador(Request $request){

        $jugador_con_cartas=$request->jugador_con_cartas;
        $cartas_comunitarias=$request->cartas_comunitarias;

        return response()->json([

            'data' => $this->partidaRepository->get_ganador($jugador_con_cartas,$cartas_comunitarias),
        ], 200);
    }
    public function actualizar_bote(Request $request){



        return response()->json([

            'data' => $this->partidaRepository->actualizar_bote($request->ronda_id),
        ], 200);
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
