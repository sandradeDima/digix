<?php

namespace App\Services;

use App\Models\PozoGanador;
use App\Repositories\PozoGanadorRepository;

class PozoGanadorService extends PozoGanadorRepository
{
    public function __construct(
        protected PozoGanador $pozoGanador
    ) {
        parent::__construct($pozoGanador);
    }

    public function obtenerGanadores($partidaId)
    {
        $ganadores = PozoGanador::with('cartas_finales.carta')
            ->whereHas('pozo', function($q) use ($partidaId) {
                $q->where('partida_id', $partidaId);
            })
            ->get();
        $resultadoGanadores = $ganadores->map(function ($ganador) {
        return [
            'pot_id'       => $ganador->pozo_id,
            'user_id'      => $ganador->user_id,
            'monto_ganado' => $ganador->monto,
            'jugada'       => $ganador->jugada,
            'cartas_finales' => $ganador->cartas_finales->map(function ($cf) {
                return [
                    'valor' => $cf->carta->valor,
                    'palo'  => $cf->carta->palo,
                ];
            })->toArray(),
        ];
    });

    return $resultadoGanadores;


    }
}
