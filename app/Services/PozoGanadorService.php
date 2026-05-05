<?php

namespace App\Services;

use App\Models\PozoGanador;
use App\Repositories\PozoGanadorRepository;
use Illuminate\Support\Facades\Log;

class PozoGanadorService extends PozoGanadorRepository
{
    public function __construct(
        protected PozoGanador $pozoGanador
    ) {
        parent::__construct($pozoGanador);
    }

    public function obtenerGanadores($partidaId)
    {
        $ganadores = PozoGanador::active()->with('cartas_finales.carta')
            ->whereHas('pozo', function($q) use ($partidaId) {
                $q->where('partida_id', $partidaId);
            })
            ->orderByDesc('id')
            ->get();

        $ganadoresNormalizados = $ganadores
            ->groupBy(function ($ganador) {
                return (int) $ganador->pozo_id . '-' . (int) $ganador->user_id;
            })
            ->map(function ($group) {
                return $group->first();
            })
            ->values()
            ->sortBy(function ($ganador) {
                return ((int) $ganador->pozo_id * 1000000) + (int) $ganador->id;
            })
            ->values();

        if ($ganadores->count() !== $ganadoresNormalizados->count()) {
            Log::warning('[showdown][obtener_ganadores][duplicados_filtrados]', [
                'partida_id' => (int) $partidaId,
                'raw_count' => $ganadores->count(),
                'normalized_count' => $ganadoresNormalizados->count(),
            ]);
        }

        $resultadoGanadores = $ganadoresNormalizados->map(function ($ganador) {
        return [
            'pot_id'       => $ganador->pozo_id,
            'user_id'      => $ganador->user_id,
            'user'=> $ganador->user,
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
