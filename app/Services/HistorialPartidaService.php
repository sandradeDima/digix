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
        protected HistorialPartidaRepository $historialPartidaRepository,
        protected PartidaService $partidaService,

    ) {
        parent::__construct($historial);
    }


    public function registrar_historial_partida($data)
    {
        try {
            //validar json
            if (!isset($data['partida']['id'])) {
                throw new Exception("Datos históricos de partida no válidos.");
            }

            DB::beginTransaction();
            $historial = [
                'partida_id' => $data['partida']['id'],
                'datos' => $data,
            ];
            $historial = $this->historialPartidaRepository->guardarTodo($historial);

            if ($historial) {
                // $this->partidaService->actualizarInformacionPartida($data['data']);
            }
            DB::commit();
            return $historial;
        } catch (Throwable $e) {
            DB::rollBack();
            throw new Exception($e->getMessage());
        }
    }
}
