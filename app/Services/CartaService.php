<?php

namespace App\Services;

use App\Models\Cartas;
use App\Repositories\CartasRepository;
use App\Repositories\CartaPrivadaRepository;
use App\Repositories\CartaComunitariaRepository;


class CartaService extends CartasRepository
{
    public function __construct(
        protected  Cartas $carta,
        protected CartaPrivadaRepository $cartaPrivadaRepository,
        protected CartaComunitariaRepository $cartaComunitariaRepository
        ) {
        parent::__construct($carta);
    }

    public function obtenerCartaPrivadaUsuarioPartida($partidaId,$userId){
        return $this->cartaPrivadaRepository->obtenerCartaPrivadaUsuarioPartida($partidaId,$userId);
    }
    // public function obtenerCartaComunitaria(){
    //     return $this->cartaComunitariaRepository->obtenerCartaComunitaria($partidaId);
    // }

}
