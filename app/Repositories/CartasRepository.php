<?php

namespace App\Repositories;

use App\Models\Cartas;
use App\Models\Saldo;

class CartasRepository extends BaseRepository
{
    public function __construct(Cartas $cartas)
    {
        parent::__construct($cartas);
    }

    public function allp()
    {
        return $this->model
            ->orderBy('created_at', 'asc')
            ->paginate(10);
    }

   public function obtenerUltimoItemExcluyendo($array, $excluir) {
        // Filtramos el array para excluir el elemento pasado como parámetro
        $filtrado = array_filter($array, function($item) use ($excluir) {
            return $item != $excluir;
        });

        // Si el array filtrado no está vacío, obtenemos el último elemento
        if (!empty($filtrado)) {
            return array_pop($filtrado);
        }

        return null; // En caso de que no haya elementos válidos, retornamos null
    }


}
