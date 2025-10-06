<?php

namespace App\Repositories;

use App\Models\CartaPrivada;


class CartaPrivadaRepository extends BaseRepository
{
    public function __construct(CartaPrivada $cartaPrivada)
    {   
        parent::__construct($cartaPrivada);
    }

    public function obtenerCartaPrivadaUsuarioPartida($partidaId, $userId){

        return $this->model->with('carta') // relación hacia el modelo Carta
        ->where('partida_id', $partidaId)
        ->where('user_id', $userId)
        ->get()
        ->map(function($cp) {
            return [
                'valor' => $cp->carta->valor,
                'palo'  => $cp->carta->palo,
            ];
        });

    }
  
   


}
