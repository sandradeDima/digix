<?php

namespace App\Services;

use App\Models\Silla;
use App\Models\Transaccion;
use App\Repositories\SillaRepository;
use App\Repositories\TransaccionRepository;

class TransaccionService extends TransaccionRepository
{
    public function __construct(
        protected  Transaccion $transaccion,
    ) {
        parent::__construct($transaccion);
    }


}
