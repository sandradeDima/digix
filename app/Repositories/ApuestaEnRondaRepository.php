<?php

namespace App\Repositories;

use App\Models\ApuestaEnRonda;

class ApuestaEnRondaRepository extends BaseRepository
{
    public function __construct(ApuestaEnRonda $apuestaRonda)
    {
        parent::__construct($apuestaRonda);
    }

    public function allp()
    {
        return $this->model
            ->orderBy('created_at', 'asc')->with('user')
            ->paginate(10);
    }
    public function get_sumaTotal()
    {
        return $this->model
            ->orderBy('created_at', 'asc')->with('user')
            ->paginate(10);
    }

    public function get_ultima_apuesta($rondaId, $userId) {
        return $this->model
            ->where('ronda_id', $rondaId)
            ->where('user_id', $userId)
            ->where('accion_jugador', '!=', 'big_blind')
            ->where('accion_jugador', '!=', 'small_blind')
            ->latest()
            ->value('accion_jugador'); // Fetches only the value of accion_jugador
    }

    public function get_primera_apuesta_ronda($rondaId){
        return $this->model
            ->where('ronda_id', $rondaId)
            ->first();
    }

    public function get_ultimas_apuestas_en_ronda($nro_apuestas, $rondaId){
        //return the latest $nro_apuestas rows where ronda_id = $rondaId
        return $this->model
            ->where('ronda_id', $rondaId)
            ->latest()
            ->take($nro_apuestas)
            ->get();
    }
    public function getAccionesDeLaRonda(int $rondaId)
    {
        return $this->model->where('ronda_id', $rondaId)->orderBy('id', 'asc')->get();
    }








}
