<?php

namespace App\Repositories;

use App\Models\AccionPermitida;

class AccionPermitidaRepository extends BaseRepository
{
    public function __construct(AccionPermitida $accionPermitida)
    {
        parent::__construct($accionPermitida);
    }


}
