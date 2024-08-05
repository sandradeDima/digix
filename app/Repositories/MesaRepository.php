<?php

namespace App\Repositories;

use App\Models\Mesa;

class MesaRepository extends BaseRepository
{
    public function __construct(Mesa $mesa)
    {
        parent::__construct($mesa);
    }

    public function allp()
    {
        return $this->model->active()->withCount('dispositivos as count_dispositivos')
            ->orderBy('created_at', 'asc')
            ->paginate(10);
    }
    public function all_sp()
    {
        return $this->model->active()
            ->orderBy('created_at', 'desc')
            ->get();
    }


    public function allFiltro($filtro)
    {


        return $this->model->active()
            ->orderBy('created_at', 'desc')
            ->where('nombre', 'LIKE', "%$filtro%")
            ->paginate(10);
    }


    public function all()
    {
        return $this->model->active()
            ->orderBy('created_at', 'asc')
            ->get();
    }

}
