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

    public function get_ganador($jugador_con_cartas,$mesa_comunitaria ){


    }





}
