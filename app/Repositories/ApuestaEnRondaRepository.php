<?php

namespace App\Repositories;

use App\Models\ApuestaEnRonda;
use Illuminate\Support\Facades\DB;
use App\Enums\Estado;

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

    public function get_ultima_apuesta($rondaId, $userId)
    {
        return $this->model
            ->where('ronda_id', $rondaId)
            ->where('user_id', $userId)
            ->where('accion_jugador', '!=', 'big_blind')
            ->where('accion_jugador', '!=', 'small_blind')
            ->latest()
            ->value('accion_jugador'); // Fetches only the value of accion_jugador
    }

    public function get_primera_apuesta_ronda($rondaId)
    {
        return $this->model
            ->where('ronda_id', $rondaId)
            ->first();
    }

    public function get_ultimas_apuestas_en_ronda($nro_apuestas, $rondaId)
    {

        return $this->model
            ->where('ronda_id', $rondaId)
            ->latest()
            ->take($nro_apuestas)
            ->get();
    }
    public function first_apuesta_ronda_user($rondaId, $userId)
    {
        $result = $this->model->where('ronda_id', $rondaId)
            ->where('user_id', $userId)
            ->select(DB::raw('SUM(monto) as monto'))
            ->first();

        if ($result) {
            $result->monto = $result->monto ?? 0;
        }

        return $result;
    }
    public function first_accion_ronda_user($rondaId, $userId)
    {
        return $this->model->active()->where('ronda_id', $rondaId)
            ->where('user_id', $userId)
            ->latest()
            ->first();
    }

    public function total_apostado_en_partida(int $partidaId, int $userId): float
    {
        return (float) $this->model->whereHas('ronda', function ($query) use ($partidaId) {
            $query->where('partida_id', $partidaId)
                ->whereIn('estado_ronda', [
                    Estado::EN_CURSO->value,
                    Estado::FINALIZADA->value
                ]);
        })
            ->where('user_id', $userId)
            ->sum('monto');
    }

    /**
     * Retorna todas las rondas de una partida (en_curso o finalizada)
     * con las apuestas de cada jugador por ronda.
     * Estructura: [ { ronda_id, nombre, estado_ronda, jugadores: [ { user_id, username, monto } ] } ]
     */
    public function apuestas_por_ronda_partida(int $partidaId): array
    {
        $rows = DB::table('apuestas_en_ronda as ar')
            ->join('rondas as r', 'r.id', '=', 'ar.ronda_id')
            ->join('users as u', 'u.id', '=', 'ar.user_id')
            ->where('r.partida_id', $partidaId)
            ->whereIn('r.estado_ronda', [Estado::EN_CURSO->value, Estado::FINALIZADA->value])
            ->select(
                'r.id as ronda_id',
                'r.nombre',
                'r.nro_ronda',
                'r.estado_ronda',
                'ar.user_id',
                'u.username',
                'ar.accion_jugador',
                'u.profile_photo_path',
                DB::raw('SUM(ar.monto) as monto_total'),
                DB::raw('MIN(ar.id) as primera_accion_id')
            )
            ->groupBy(
                'r.id',
                'r.nombre',
                'r.nro_ronda',
                'r.estado_ronda',
                'ar.user_id',
                'u.username',
                'ar.accion_jugador',
                'u.profile_photo_path'
            )
            ->orderBy('r.nro_ronda', 'asc')
            ->orderBy('primera_accion_id', 'asc')
            ->get();

        // Agrupar por ronda
        $rondas = [];
        foreach ($rows as $row) {
            $key = $row->ronda_id;
            if (!isset($rondas[$key])) {
                $rondas[$key] = [
                    'ronda_id' => $row->ronda_id,
                    'nombre' => $row->nombre,
                    'nro_ronda' => $row->nro_ronda,
                    'estado_ronda' => $row->estado_ronda,
                    'jugadores' => [],
                ];
            }
            $rondas[$key]['jugadores'][] = [
                'user_id' => $row->user_id,
                'username' => $row->username,
                'monto' => (float) $row->monto_total,
                'accion_jugador' => $row->accion_jugador,
                'avatar' => $row->profile_photo_path,

                // 'avatar'         => $row->profile_photo_path 
                //         ? asset('storage/' . $row->profile_photo_path) 
                //         : asset('images/default_user.jpg'),

            ];
        }

        return array_values($rondas);
    }

    public function verificar_apuesta($jugador_id, $ronda_id)
    {
        return $this->model->active()
            ->where('user_id', $jugador_id)
            ->where('ronda_id', $ronda_id)
            ->first();
    }






}
