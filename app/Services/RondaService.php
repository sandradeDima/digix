<?php

namespace App\Services;

use App\Models\Ronda;
use App\Repositories\ApuestaEnRondaRepository;
use App\Repositories\RondaRepository;
use App\Enums\Estado;
use App\Services\JugadoresPartidaService;

class RondaService extends RondaRepository
{
    public function __construct(
        protected  Ronda $ronda,
        protected JugadoresPartidaService $jugadoresPartidaService,
        protected ApuestaEnRondaRepository $apuestaEnRondaRepository
    ) {
        parent::__construct($ronda);
    }

    public function obtenerCartasComunitarias($partidaId)
    {

        $rondas = Ronda::active()->with('carta_comunitarias.carta')
            ->where('partida_id', $partidaId)
            ->where('nombre', '!=', Estado::PRE_FLOP->value)
            ->get();

        return  $rondas->mapWithKeys(function ($ronda) {
            $nombre = strtolower($ronda->nombre); // flop, turn, river

            $cartas = $ronda->carta_comunitarias->map(function ($cc) {
                return [
                    'valor' => $cc->carta->valor,
                    'palo'  => $cc->carta->palo,
                ];
            });

            return [$nombre => $cartas];
        })->toArray();

        // return $comunitarias;
    }
    public function obtenerTurnoRondaActiva($partidaId){

        try {

            $jugador = $this->jugadoresPartidaService->obtenerTurnoActual($partidaId);

            $ronda = Ronda::active()
                ->with(['acciones_permitidas' => function($query) {
                    $query->active();
                }])
                ->where('partida_id', $partidaId)
                ->where('estado_ronda', Estado::EN_CURSO->value)
                ->first();

            return [
                'jugador_id' => $jugador?->id ?? "",
                'fase' => $ronda?->estado_ronda ?? "",
                'acciones_permitidas' => $ronda?->acciones_permitidas ?? []
            ];


        } catch (\Throwable $th) {
            throw new \Exception($th->getMessage());
        }

    }
    public function obtenerCartasComunitariasDeRonda($partidaId,$nroRonda){
        try {
            $rondas = Ronda::active()
                ->with('carta_comunitarias.carta')
                ->where('partida_id', $partidaId)
                ->where('nombre', '!=', Estado::PRE_FLOP->value)
                ->where('nro_ronda', '<=', $nroRonda)
                ->get();

            if ($rondas->isEmpty()) {
                return collect();
            }

            $cartas = $rondas->flatMap(function ($ronda) {
                return $ronda->carta_comunitarias->map(function ($cc) {
                    return (object) [
                        'valor' => $cc->carta->valor,
                        'palo'  => $cc->carta->palo,
                    ];
                });
            })->values();

            return $cartas;



        //    $ronda = Ronda::active()
        //         ->with('carta_comunitarias.carta')
        //         ->where('partida_id', $rondaId)
        //         ->where('nro_ronda', '<=', $nroRonda)
        //         ->get();

        //     if (!$ronda) {
        //         return [];
        //     }

        // return $ronda->carta_comunitarias->map(function ($cc) {
        //     return (object) [
        //         'valor' => $cc->carta->valor,
        //         'palo'  => $cc->carta->palo,
        //     ];
        // })->values();





        } catch (\Throwable $th) {
            throw new \Exception($th->getMessage());
        }


    }
    public function obtenerCartasComunitariasUnificado($partidaId){
        try {
            $ronda_curso = $this->first_ronda_en_curso($partidaId);
            
            $rondas = Ronda::active()
                ->with('carta_comunitarias.carta')
                ->where('partida_id', $partidaId)
                ->where('nombre', '!=', Estado::PRE_FLOP->value)
                ->where('nro_ronda', '<=', $ronda_curso?->nro_ronda ?? 4)
                ->get();

            if ($rondas->isEmpty()) {
                return collect();
            }
            $cartas = $rondas->flatMap(function ($ronda) {
                return $ronda->carta_comunitarias->map(function ($cc) {
                    return (object) [
                        'valor' => $cc->carta->valor,
                        'palo'  => $cc->carta->palo,
                    ];
                });
            })->values();

            return $cartas;


        } catch (\Throwable $th) {
            throw new \Exception($th->getMessage());
        }
    }
    public function eliminarApuestasEnRonda($idsApuestasEnRonda){
        return $this->apuestaEnRondaRepository->eliminarArrayId($idsApuestasEnRonda);
    }

}
