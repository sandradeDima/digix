<?php

namespace App\Services;

use App\Models\Ronda;
use App\Repositories\RondaRepository;

class RondaService extends RondaRepository
{
    public function __construct(
        protected  Ronda $ronda,
    ) {
        parent::__construct($ronda);
    }


}

