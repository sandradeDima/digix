<?php

namespace App\Services;

use App\Models\Ronda;
use App\Repositories\RondaRepository;
use App\Enums\Estado;
use App\Services\JugadoresPartidaService;

class RondaService extends RondaRepository
{
    public function __construct(
        protected  Ronda $ronda,
        protected JugadoresPartidaService $jugadoresPartidaService
    ) {
        parent::__construct($ronda);
    }

    public function obtenerCartasComunitarias($partidaId)
    {
        
        $rondas = Ronda::active()->with('carta_comunitarias.carta')
            ->where('partida_id', $partidaId)
            ->get();        

        return  $rondas->mapWithKeys(function ($ronda) {
            $nombre = strtolower($ronda->nombre); // ej: flop, turn, river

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
                ->with('acciones_permitidas')
                ->where('estado_ronda', Estado::EN_CURSO->value)
                ->first();

            return [
                'jugador_id' => $jugador->id,
                'fase' => $ronda?->estado_ronda ?? null,
                'acciones_permitidas' => $ronda?->acciones_permitidas ?? []
            ];

            
        } catch (\Throwable $th) {
            throw new \Exception($th->getMessage());
        }

       
   
        
    }
}
