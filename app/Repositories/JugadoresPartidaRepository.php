<?php

namespace App\Repositories;

use App\Models\JugadoresPartida;

class JugadoresPartidaRepository extends BaseRepository
{
    public function __construct(JugadoresPartida $jpartida)
    {
        parent::__construct($jpartida);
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
    public function get_jugadores_partida($partida_id){
         return $this->model->active()
         ->where('partida_id',$partida_id)
         ->whereNotNull('mesa_id')
         ->where('vinculado',1)
         ->get();
    
     }

    // api
    public function getCount($mesa_id)
    {
        return $this->model->active()
            ->where('mesa_id',$mesa_id)
            ->get();
    }

    



}
