<?php

namespace App\Repositories;

use App\Models\Partida;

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
            ->where('estado_partida','finalizado')
            ->where('estado_juego','iniciado')
            ->get();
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
