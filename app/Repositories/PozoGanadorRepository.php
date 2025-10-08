<?php

namespace App\Repositories;

use App\Models\PozoGanador;

class PozoGanadorRepository extends BaseRepository
{
    public function __construct(PozoGanador $pozo)
    {
        parent::__construct($pozo);
    }


}
