<?php

namespace App\Services;

use App\Models\Pozo;
use App\Repositories\PozoRepository;
use App\Services\PozoGanadorService;
use App\Repositories\PozoJugadorRepository;
use App\Enums\Estado;
class PozoService extends PozoRepository
{
    public function __construct(
        protected Pozo $pozo,
        protected PozoGanadorService $pozoGanadorService,
        protected PozoJugadorRepository $pozoJugadorRepository
    ) {
        parent::__construct($pozo);
    }

    public function obtenerPozos($partidaId)
    {
        $pozos = Pozo::active()->with('jugadores')
            ->where('partida_id', $partidaId)
            ->get();

        $resultado = $pozos->map(function ($pozo, $index) {
            return [
                'pot_id' => $pozo->id,
                'tipo' => $pozo->tipo, //$index === 0 ? 'main' : 'side', 
                'monto' => $pozo->jugadores->sum('monto_contribuido'),//$pozo->monto,
                'estado' => $pozo->estado_pozo,
                'jugadores_elegibles' => $pozo->jugadores->map(function ($jugador) {
                    return [
                        'user_id' => $jugador->user_id,
                        'monto_contribuido' => $jugador->monto_contribuido,
                    ];
                })->toArray(),
            ];
        });
        return $resultado;

    }
    public function obtenerBoteTotal($pozos)
    {
        return $pozos->sum('monto');
        // $totalPozos = $pozos->sum(function ($pozo) {
        //     return $pozo->jugadores->sum('monto_contribuido');
        // });
        // return $totalPozos;
    }
    public function obtenerGanadores($partidaId)
    {
        return $this->pozoGanadorService->obtenerGanadores($partidaId);
    }

    public function crearPozoInicial($partidaId, $rondaId)
    {

        $dato = [
            "partida_id" => $partidaId,
            "ronda_id" => $rondaId,
            "monto" => 0,
            "estado_pozo" => Estado::ABIERTO->value,
            "tipo" => Estado::MAIN->value,
        ];

        return $this->crear($dato);
    }

    public function eliminarPozoGanador($idsPozoGanadores)
    {
        return $this->pozoGanadorService->eliminarArrayId($idsPozoGanadores);
    }

    // Backward-compatible alias used by some legacy callers.
    public function eliminarPozoGanadores($idsPozoGanadores)
    {
        return $this->eliminarPozoGanador($idsPozoGanadores);
    }

    public function eliminarPozoJugador($idsPozoJugadores)
    {
        return $this->pozoJugadorRepository->eliminarArrayId($idsPozoJugadores);
    }
}
