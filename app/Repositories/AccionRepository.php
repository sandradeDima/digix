<?php

namespace App\Repositories;

use App\Models\Acciones;
use App\Models\Cartas;
use Illuminate\Support\Collection;

class AccionRepository extends BaseRepository
{
    public function __construct(Acciones $acciones)
    {
        parent::__construct($acciones);
    }

    public function allp()
    {
        return $this->model
            ->orderBy('created_at', 'asc')
            ->paginate(10);
    }

    public function guardar_accion($lista_acciones){

        $accion=new Acciones();
        $accion->accion=json_encode($lista_acciones);
        $accion->save();
    }





}

