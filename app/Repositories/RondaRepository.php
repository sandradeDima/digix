<?php

namespace App\Repositories;

use App\Enums\Estado;
use App\Models\Ronda;
use Illuminate\Support\Facades\DB;

class RondaRepository extends BaseRepository
{
    public function __construct(Ronda $ronda)
    {
        parent::__construct($ronda);
    }
    public function first_ronda_partida($partidaId)
    {
        return $this->model->where('partida_id', $partidaId)
            ->where('nombre', Estado::PRE_FLOP->value)
            ->first();
    }
    public function first_ronda_en_curso($partidaId)
    {
        return $this->model->where('partida_id', $partidaId)
        ->where('estado_ronda',Estado::EN_CURSO->value)
        ->first();
    }
    public function find_apuestas_ronda_user($partidaId, $userId)
    {
        return $this->model->where('partida_id', $partidaId)->with('apuestas_en_rondas')
            ->withSum(['apuestas_en_rondas as monto_apuestas' => function ($query) use ($userId) {
                $query->where('user_id', $userId);
            }], 'monto')
            ->get();
    }


    public function getSumaTotalApuestasEnRondas($partidaId)
    {
        return $this->model->where('partida_id', $partidaId)
            ->withSum('apuestas_en_rondas as monto_apuesta_ronda',  DB::raw('COALESCE(monto, 0)'))
            ->get()
            ->map(function ($apuesta) {
                $apuesta->monto_apuesta_ronda = $apuesta->monto_apuesta_ronda ?? 0;
                return $apuesta;
            });
    }
    public function getApuestasMaximaEnRondas($partidaId)
    {
        //return $this->model->where('partida_id', $partidaId)
        return $this->model->where('partida_id', $partidaId)
            ->withSum(['apuestas_en_rondas as monto_apuestas' => function ($query) {
                $query->groupBy('user_id');
            }], 'monto')
            ->get();

        return $this->model->where('ronda_id', $rondaId)
            ->where('user_id', $userId)->select(DB::raw('SUM(monto) as monto'))->get()
            ->map(function ($apuesta) {
                $apuesta->monto = $apuesta->monto ?? 0;
                return $apuesta;
            })
            ->first();
    }

    public function getSumaTotalRondas($partidaId)
    {
        return $this->model->where('partida_id', $partidaId)
            ->withSum('apuestas_en_rondas', 'monto')
            ->select('partida_id', DB::raw('SUM(monto_bote) as total_bote'))
            ->groupBy('partida_id')
            ->get();
    }
    public function totalBoteRonda($partidaId)
    {
        $dato = $this->getSumaTotalApuestasEnRondas($partidaId);
        return  $dato->sum('monto_apuesta_ronda');
    }
    public function actualizarApuestasRonda($partidaId)
    {
        $datos = self::getSumaTotalApuestasEnRondas($partidaId);
        foreach ($datos as $valor) {
            if ($valor->monto_apuesta_ronda > 0) {
                $item_r = Ronda::find($valor->id);
                $item_r->monto_bote = $valor->monto_apuesta_ronda;
                $item_r->update();
            }
        }
    }
    public function get_ronda_ejecutado($partidaId, $nroRonda)
    {
        return $this->model->where('partida_id', $partidaId)
            ->where('nro_ronda', $nroRonda)
            ->first();
    }
    public function cambiar_estado_ronda($partidaId, $estadoRonda, $nroRonda)
    {
        $model_r = $this->model->where('partida_id', '=', $partidaId)
            ->where('nro_ronda', "=", $nroRonda)
            ->first();
        $model_r->estado_ronda = $estadoRonda;
        $model_r->save();
        error_log("Finalizar ultima ronda $model_r");

        return $model_r;
    }
    public function actualizar_estado($partidaId, $nombre)
    {

        $rondaActual = $this->model->where('partida_id', '=', $partidaId)
            ->where('nombre', "=", $nombre)
            ->first();
        if ($rondaActual) {
            $rondaActual->estado_ronda = 'en_curso';
            $rondaActual->update();
            $model = $this->model->where('partida_id', '=', $partidaId)
                ->where('estado_ronda', "=", 'en_curso')
                ->first();
            if ($rondaActual->id != $model->id) {
                $model->estado_ronda = 'pendiente';
                $model->update();
            }
        } else {
            throw new \Exception("La ronda actual no es válida.");
        }

        return $rondaActual;
    }
    public function finalizar_ultima_ronda($partidaId, $nroRonda)
    {
        try {
            error_log('finalizar_ultima_ronda');
            error_log($partidaId);
            error_log($nroRonda);
            $model_r = $this->model->where('partida_id', '=', $partidaId)
                ->where('nro_ronda', "=", $nroRonda)
                ->first();

            if (!$model_r) {
                throw new \Exception("No model found for partida_id: {$partidaId}, nro_ronda: {$nroRonda}");
            }

            $model_r->estado_ronda = Estado::FINALIZADA->value;// 'finalizado';
            $model_r->save();
            error_log("Finalizar ultima ronda $model_r");

            $this->registrarBitacora($model_r, self::ACCION_ACTUALIZAR);
            return $model_r;
        } catch (\Exception $e) {
            error_log("Error in finalizar_ultima_ronda: {$e->getMessage()}");
            throw $e; // Rethrow to handle error in the caller
        }
    }
}
