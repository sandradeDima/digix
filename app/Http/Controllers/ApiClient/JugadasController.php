<?php

namespace App\Http\Controllers\ApiClient;

use App\Http\Controllers\Controller;
use App\Models\PartidaCartas;
use App\Models\Ronda;
use App\Repositories\juegoRepository;
use Illuminate\Http\Request;
use Exception;

class JugadasController extends Controller
{
    private $juegoRepository;
    public function __construct( juegoRepository  $juegoRepository   )
    {
       // $this->middleware('auth:api');
        $this->juegoRepository = $juegoRepository;


    }



    public function get_ganador2(Request $request){

        $jugadores=PartidaCartas::with('carta')->where('partida_id', $request->partida_id)->get();

        $agrupadoPorUsuario = collect($jugadores)->groupBy('user_id')->map(function ($items, $key) {
            return [

                'user_id' => $key,
                'cartas' => $items->map(function ($item) {
                    return $item['carta'];
                })->toArray()
            ];
        })->values()->toArray();

    //  return $agrupadoPorUsuario;


        $rondas=Ronda::where('nro_ronda','>',1)->where('partida_id','=',$request->partida_id)->pluck('cartas_comunitarias');

        $resp= $rondas->map(function ($cartas){
            return  json_decode($cartas,true);
        });

        $cartas=array();

        foreach ($resp as $items){
            foreach ($items as $carta){
                array_push($cartas, $carta );
            }
        }



        /*  $lista=array();
        foreach ($agrupadoPorUsuario  as  $item){
             array_push($lista,$item["cartas"]);
         }*/


        $dato=array();

        foreach ($agrupadoPorUsuario  as  $item){
         $dato[$item["user_id"]]=$item["cartas"];
        }
        $dato["mesa"]=$cartas;
       // $dato["jugadores"]=$lista;


       // return $dato;

        return response()->json([
            'ganador'=>$this->juegoRepository->get_ganador($dato)
        ], 200);
    }
    public function get_ganador(Request $request)
    {
        try {


           return response()->json([
                'ganador'=>$this->juegoRepository->get_ganador($request)
            ], 200);

        } catch (Exception $e){
            return response()->json([
                'error'=>$e->getMessage(),
            ], 403);

        }

    }


}
