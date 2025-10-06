<?php

namespace App\Repositories;

 use App\Repositories\BaseRepository;
use App\Models\PozoGanador;

class PozoGanadorRepository  extends BaseRepository
{
    public function __construct(PozoGanador $pozoGanador)
    {
        parent::__construct($pozoGanador);
    }



}
