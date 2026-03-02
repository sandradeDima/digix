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


    
  


}
