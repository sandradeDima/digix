<?php

namespace App\Repositories;

use App\Models\ApuestaEnRonda;
use App\Models\Partida;
use App\Models\PartidaCartas;
use App\Models\Ronda;
use Illuminate\Support\Facades\DB;




class PartidaRepository extends BaseRepository
{
    public function __construct(Partida $partida)
    {
        parent::__construct($partida);
    }

    public function allp()
    {
        return $this->model->active()->with('mesa')
            ->orderBy('created_at', 'asc')
            ->paginate(10);
    }
    public function first_partida($mesa_id)
    {
        $partidasConMesas = DB::table('partidas as p')
        ->join('mesas as m', 'p.mesa_id', '=', 'm.id')
        ->where('p.mesa_id',$mesa_id)
        ->where('estado_partida','en_espera')
        ->orwhere('estado_partida','en_curso')
        ->select('p.id','p.codigo','p.monto_total_bote','p.estado_partida','p.mesa_id','p.tipo_poker','p.estado_juego',
             'm.descripcion as nombre_mesa', 'm.tiempo_turno','m.time_bank','m.max_time_bank')
        ->first();
        return $partidasConMesas;
/*
        return $this->model->active()
        ->where('mesa_id',$mesa_id)
        ->where('estado_partida','en_espera')
        ->orwhere('estado_partida','en_curso')
        ->select('id','codigo','monto_total_bote','estado_partida','mesa_id','tipo_poker','estado_juego')->first();
        */
    }
    public function get_partida_ronda($partida_id)
    {
        return $this->model->active()->where('id',$partida_id)->with('rondas')
            ->orderBy('created_at', 'asc')
            ->first();
    }
    public function get_partida_ronda_cartas($partidaId,$nroRonda){
        return $this->model->active()->where('id',$partidaId)
        ->with(['rondas' => function($query) use($nroRonda){
            $query->where('nro_ronda','<=',$nroRonda)->orderBy('nro_ronda','asc');
        }])
        ->orderBy('created_at', 'asc')
        ->first();
    }


    public function all()
    {
        return $this->model->active()
            ->orderBy('created_at', 'asc')
            ->get();
    }


    public function get_partidas_activo_en_mesa($mesa_id)
    {
        return $this->model->active()
            ->where('mesa_id',$mesa_id)
            ->where('estado_juego','iniciado')
            ->count();
    }

    public function get_partidas_finalizado_grupo_iniciado_mesa($mesa_id){
        return $this->model->active()
            ->where('mesa_id',$mesa_id)
            ->where('estado_juego','iniciado')
            ->get();
    }


    public function get_ganador($partida_id ){

       $jugadores=PartidaCartas::with('carta')->where('partida_id', $partida_id)->get();

        $agrupadoPorUsuario = collect($jugadores)->groupBy('user_id')->map(function ($items, $key) {
            return [
                'nivel'=>0,
                'user_id' => $key,
                'cartas' => $items->map(function ($item) {
                    return $item['carta'];
                })->toArray()
            ];
        })->values()->toArray();

       // return $agrupadoPorUsuario;


        $rondas=Ronda::active()->where('nro_ronda','>',1)->where('partida_id','=',$partida_id)->pluck('cartas_comunitarias');

        $resp= $rondas->map(function ($cartas){
            return  json_decode($cartas,true);
        });

       $cartas=array();

       foreach ($resp as $items){
           foreach ($items as $carta){
               array_push($cartas, $carta );
           }
       }

       return $cartas;
    }
  public function actualizar_bote($ronda_id ){

        $apuestas_rondas=ApuestaEnRonda::where('ronda_id','=',$ronda_id)->where('accion_jugador','=','subir')->get();

        $apuesta_total=0;
        foreach($apuestas_rondas as $apuesta){
              $apuesta_total=floatval($apuesta_total)+ floatval($apuesta->monto);
        }


        $ronda=Ronda::where('id','=',$ronda_id)->first();
        $ronda->monto_bote= floatval($apuesta_total);
        $ronda->save();

       $total_bote= Ronda::Encurso()->where('partida_id', '=',  $ronda->partida_id)->sum('monto_bote');

        $partida=Partida::where('id','=',$ronda->partida_id)->first();
        $partida->monto_total_bote=$total_bote;
        $partida->save();



    }



    public function get_partida_mesa_jugadores($mesa_id){
        return $this->model->active()
            ->with(['jugadores_partidas' => function($query){
                $query->where('estado','=','activo')->with('user');
            }])
            ->where('mesa_id',$mesa_id)
            ->where('estado_partida','en_espera')
            ->orwhere('estado_partida','en_curso')
            ->first();
    }
    // public function verify_is_small_blind($mesa_id,$user_id){
    //     $model_p=  $this->model->active()
    //         ->with(['jugadores_partidas' => function($query) use($user_id){
    //             $query->where('estado','=','activo')
    //                 ->where('is_small_blind',true)
    //                 ->where('user_id',$user_id);
    //         }])
    //         ->where('mesa_id',$mesa_id)
    //         ->where('estado_partida','en_espera')
    //         ->orwhere('estado_partida','en_curso')
    //         ->first();
    //     if(count($model_p->jugadores_partidas)==1){
    //          return true;
    //      }
    //      return false;
    // }






}
