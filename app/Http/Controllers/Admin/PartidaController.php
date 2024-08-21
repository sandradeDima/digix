<?php

namespace App\Http\Controllers\Admin;

use App\Models\Dispositivo;
use App\Models\Mesa;
use App\Models\Partida;
use App\Models\Silla;
use App\Repositories\MesaRepository;
use App\Repositories\DispositivoRepository;
use App\Repositories\SillaRepository;

use App\Models\JugadoresPartida;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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

        try{



            $mesa= Mesa:: withCount('dispositivos as count_dispositivos')->findOrFail($request->mesa_id);

             if($mesa->count_dispositivos< $mesa->min_jugadores){
                 return response()->json([
                     'status' => 'error',
                     'code'=>200,
                     'message' => 'La cantidad mínima de jugadores es '.$mesa->min_jugadores,
                     'data' => '',
                 ], 200);
             }
            $partida_en_curso= Partida::active()->where('mesa_id','=',$mesa->id)->where('estado_partida','=','en_espera')->first();

            if(!$partida_en_curso ){
                DB::beginTransaction();
                $dato=  Partida::max('id');
                $newid=     $dato+1;
                $partida= new Partida();
                $partida->codigo= "M".$mesa->id."P".$newid;
                $partida->mesa_id= $mesa->id;
                $partida->fecha_hora_iniciado= now();
                $partida->save();

               // $dispositivos=Dispositivo::active()->where('mesa_id','=',$mesa->id)->get();
                $sillas=Silla::active()->where('mesa_id','=',$mesa->id)->get();
                foreach ($sillas as $silla) {
                    $datop=  JugadoresPartida::max('id');
                    $newidp=     $datop+1;
                    $jugador= new JugadoresPartida();
                    $jugador->posicion_jugador_en_silla=$silla->orden;
                    $jugador->partida_id=$partida->id;
                    //$jugador->user_id=   ->id;

                    $jugador->save();
                }

                DB::commit();


                return response()->json([
                    'status' => 'success',
                    'code'=>200,
                    'message' => 'Dato recuperado exitosamente!',
                    'data' => $partida,
                ], 200);
            }else{

                return response()->json([
                    'estatus'=>'error',
                    'code'=>200,
                    'error' => 'Ocurrió un error',
                    'message' => 'La Mesa tiene una partida en proceso'
                ], 200);

            }



        }catch (\Throwable $th){
            DB::rollBack();
            return response()->json([
                'estatus'=>'error',
                'code'=>500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }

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
