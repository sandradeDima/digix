<?php

namespace App\Services;

use App\Models\JugadoresPartida;
use App\Repositories\JugadoresPartidaRepository;

class JugadoresPartidaService extends JugadoresPartidaRepository
{
    public function __construct(
        protected JugadoresPartida $jugadoresPartida
    ) {
        parent::__construct($jugadoresPartida);
    }

    public function obtenerTurnoActual($partidaId)
    {
        return $this->jugadorTurnoActual($partidaId);
    }
}
