<?php

namespace App\Repositories;

use App\Models\MonedasPredefinidas;
 

class MonedasPredefinidasRepository extends BaseRepository
{
    public function __construct(MonedasPredefinidas $monedaPredefinidas)
    {
        parent::__construct($monedaPredefinidas);
    }

    public function allp()
    {
        return $this->model->active()->jugador()
            ->orderBy('created_at', 'desc')
            ->paginate(10);
    }
    public function obtenerTodasIngreso()
    {
      
        return $this->model->active()->ingreso()
            ->orderBy('created_at', 'desc')->get();
    }
    public function obtenerTodasRetiro()
    {
        return $this->model->active()->retiro()
            ->orderBy('created_at', 'desc')->get();
    }
    

}
