<?php

namespace App\Repositories;

use App\Models\PozoJugador;

class PozoJugadorRepository extends BaseRepository
{
    public function __construct(PozoJugador $pozoJugador)
    {
        parent::__construct($pozoJugador);
    }


}
