<?php

namespace App\Services;

use App\Models\Cartas;
use App\Models\CartaPrivada;
use App\Models\Ronda;
use App\Repositories\JuegoRepository;
use App\Repositories\PartidaRepository;
use App\Repositories\SaldoRepository;
use App\Repositories\TransaccionRepository;
use App\Utils\RespuestaHelper;

class JuegoService extends JuegoRepository
{
    public function __construct(
        protected  Cartas $cartas,
        protected TransaccionRepository $transaccionRepository,
        protected SaldoRepository $saldoRepository,
        protected PartidaRepository $partidaRepository
    ) {
        parent::__construct($cartas);
    }

   
   
}
