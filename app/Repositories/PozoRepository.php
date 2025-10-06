<?php

namespace App\Repositories;

use App\Models\Pozo;

class PozoRepository extends BaseRepository
{
    public function __construct(Pozo $pozo)
    {
        parent::__construct($pozo);
    }


}
