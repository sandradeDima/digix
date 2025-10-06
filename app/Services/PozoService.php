<?php

namespace App\Services;

use App\Models\Pozo;
use App\Repositories\PozoRepository;
use App\Services\PozoGanadorService;
class PozoService extends PozoRepository
{
    public function __construct(
        protected Pozo $pozo,
        protected PozoGanadorService $pozoGanadorService
    ) {
        parent::__construct($pozo);
    }

    public function obtenerPozos($partidaId)
    {
        $pozos = Pozo::with('jugadores')
            ->where('partida_id', $partidaId)
            ->get();       

        $resultado = $pozos->map(function ($pozo, $index) {
                return [
                    'pot_id' => $pozo->id,
                    'tipo'   => $pozo->tipo, //$index === 0 ? 'main' : 'side', 
                    'monto'  => $pozo->jugadores->sum('monto_contribuido'),//$pozo->monto,
                    'estado' => $pozo->estado_pozo,
                    'jugadores_elegibles' => $pozo->jugadores->map(function ($jugador) {
                        return [
                            'user_id'           => $jugador->user_id,
                            'monto_contribuido' => $jugador->monto_contribuido,
                        ];
                    })->toArray(),
                ];
            });
            return $resultado;

    }
    public function obtenerGanadores($partidaId){
        return $this->pozoGanadorService->obtenerGanadores($partidaId);
    }
}
