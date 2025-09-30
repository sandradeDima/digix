<?php

namespace App\Repositories;

use App\Models\CartaPrivada;
use App\Models\Cartas;
use App\Models\Saldo;
use Illuminate\Support\Collection;

class CartaPrivadaRepository extends BaseRepository
{
    public function __construct(CartaPrivada $cartaPrivada)
    {
        parent::__construct($cartaPrivada);
    }


}
