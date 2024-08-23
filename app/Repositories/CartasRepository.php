<?php

namespace App\Repositories;

use App\Models\Cartas;
use App\Models\Saldo;
use Illuminate\Support\Collection;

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


    public function all_sinp()
    {
        return $this->model
            ->orderBy('created_at', 'asc')
            ->get(10);
    }

   public function obtenerUltimoItemExcluyendo(Collection $collection, array $excluir) {
       $array = $collection->toArray();
       $filtrado = array_filter($array, function($item) use ($excluir) {
           return $item != $excluir;
       });
       if (!empty($filtrado)) {
           return array_pop($filtrado);
       }

       return null;
   }


}
