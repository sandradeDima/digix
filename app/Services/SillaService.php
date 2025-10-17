<?php

namespace App\Services;

use App\Models\Silla;
use App\Repositories\SillaRepository;

class SillaService extends SillaRepository
{
    public function __construct(
        protected  Silla $silla,
    ) {
        parent::__construct($silla);
    }

    public function obtenerSillas($mesaId)
    {
        return  $this->active()->with('mesa', 'dispositivo')
            ->where('mesa_id', $mesaId);
    }
}
