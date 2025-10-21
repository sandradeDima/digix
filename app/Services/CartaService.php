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
    public function guardarCartaPrivada($carta){
        return $this->cartaPrivadaRepository->save($carta);
    }
    public function guardarCartaComunitaria($carta){
        return $this->cartaComunitariaRepository->save($carta);
    }


    public function eliminarCartaComunitariaDeRonda($idsCartasComunitarias){
        return $this->cartaComunitariaRepository->eliminarArrayId($idsCartasComunitarias);
        
    }
    public function eliminarCartaPrivadaDePartida($idsCartasPrivadas){
        return $this->cartaComunitariaRepository->eliminarArrayId($idsCartasPrivadas);
    }
 

}
