<?php

namespace App\Repositories;

use App\Models\CartaFinal;

class CartaFinalRepository extends BaseRepository
{
    public function __construct(CartaFinal $cartaFinal)
    {
        parent::__construct($cartaFinal);
    }


}
