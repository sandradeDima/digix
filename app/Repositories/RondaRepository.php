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
            ->where('estado_ronda', Estado::EN_CURSO->value)
            ->orderByDesc('nro_ronda')
            ->first();
    }
    public function ultima_ronda_valida($partidaId)
    {
        return $this->model->where('partida_id', $partidaId)
            ->whereIn('estado_ronda', [Estado::EN_CURSO->value, Estado::FINALIZADA->value])
            ->latest('id') // Obtenemos la más reciente
            ->first();
    }

    public function get_cartas_comunitarias_finalizadas($partidaId)
    {
        return $this->model->where('partida_id', $partidaId)
            ->where('nombre', '!=', Estado::PRE_FLOP->value)
            ->where('estado_ronda', Estado::FINALIZADA->value)
            ->with('carta_comunitarias.carta')
            ->get();
    }

    public function verificarFinalizado($partidaId): bool
    {
        $existePendiente = $this->model->where('partida_id', $partidaId)
            ->where('nombre', '!=', Estado::PRE_FLOP->value)
            ->where('estado_ronda', '!=', Estado::FINALIZADA->value)
            ->exists();

        return !$existePendiente;
    }


    public function getSumaTotalApuestasEnRondas($partidaId)
    {
        return $this->model->where('partida_id', $partidaId)
            ->withSum('apuestas_en_rondas as monto_apuesta_ronda', DB::raw('COALESCE(monto, 0)'))
            ->get()
            ->map(function ($apuesta) {
                $apuesta->monto_apuesta_ronda = $apuesta->monto_apuesta_ronda ?? 0;
                return $apuesta;
            });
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

        $nuevaRonda = $this->model->where('partida_id', '=', $partidaId)
            ->where('nombre', "=", $nombre)
            ->first();

        if (!$nuevaRonda) {
            throw new \Exception("La ronda '$nombre' no existe para esta partida.");
        }

        $rondaAnterior = $this->model->where('partida_id', $partidaId)
            ->where('estado_ronda', Estado::EN_CURSO->value)
            ->first();

        if ($rondaAnterior && $rondaAnterior->id !== $nuevaRonda->id) {
            $this->actualizar($rondaAnterior, ['estado_ronda' => Estado::FINALIZADA->value]);
        }

        $this->actualizar($nuevaRonda, ['estado_ronda' => Estado::EN_CURSO->value]);

        return $nuevaRonda;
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
    public function avanzarRonda($partidaId)
    {
        $rondaActual = $this->model->where('partida_id', $partidaId)
            ->where('estado_ronda', Estado::EN_CURSO->value)
            ->first();

        if (!$rondaActual) {
            throw new \Exception("No hay ninguna ronda en curso para esta partida.");
        }

        $siguienteRonda = $this->model->where('partida_id', $partidaId)
            ->where('id', '>', $rondaActual->id)
            ->orderBy('id', 'asc')
            ->first();

        $this->actualizar($rondaActual, ['estado_ronda' => Estado::FINALIZADA->value]);

        if ($siguienteRonda) {
            $this->actualizar($siguienteRonda, ['estado_ronda' => Estado::EN_CURSO->value]);
            return $siguienteRonda;
        }

        return $rondaActual;
    }

}
