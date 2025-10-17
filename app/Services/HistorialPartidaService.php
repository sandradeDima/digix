<?php

namespace App\Services;

use App\Models\HistorialPartida;
use App\Repositories\HistorialPartidaRepository;
use Illuminate\Http\Response;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Throwable;

class HistorialPartidaService extends HistorialPartidaRepository
{
    public function __construct(
        HistorialPartida $historial,
        protected  HistorialPartidaRepository $historialPartidaRepository,
        protected  PartidaService $partidaService,

    ) {
        parent::__construct($historial);
    }


    public function registrar_historial_partida($data)
    {
        try {
            //validar json
            if (!isset($data->partida_id) || !isset($data->data)) {
                throw new Exception("Datos históricos de partida no válidos.");
            }

            DB::beginTransaction();
            $historial = $this->crear([
                'partida_id'  => $data->partida_id,
                'datos' => $data->data,
            ]);
            $datos = json_decode($data->getContent());
            $this->partidaService->actualizarInformacionPartida($datos->data);
            DB::commit();
            return $historial;
        } catch (Throwable $e) {
            DB::rollBack();
            throw new Exception($e->getMessage());
        }
    }
}
