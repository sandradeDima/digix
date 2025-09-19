<?php

namespace App\Services;

use App\Models\Cartas;
use App\Repositories\CartasRepository;

class CartaService extends CartasRepository
{
    public function __construct(
        protected  Cartas $carta,
    ) {
        parent::__construct($carta);
    }

}
