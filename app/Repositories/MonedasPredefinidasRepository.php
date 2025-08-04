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
    public function obtenerTodasIngreso($ordenCampo,$ordenDireccion)
    {
        return $this->model->active()->ingreso()
            ->orderBy($ordenCampo, $ordenDireccion)
            ->get();
    }
    public function obtenerTodasRetiro($ordenCampo,$ordenDireccion)
    {
        return $this->model->active()->retiro()
            ->orderBy($ordenCampo, $ordenDireccion)
            ->get();
    }
    

}
