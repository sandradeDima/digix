<?php

namespace App\Http\Controllers\ApiClient;

use App\Http\Controllers\Controller;
use App\Services\HistorialPartidaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HistorialPartidaController extends Controller
{

    public function __construct(
        protected HistorialPartidaService $historialpartidaService,
    ) {
    }


    public function registrar_historial_partida(Request $request)
    {
        try {

            $datos = $request->json()->all();

            $resp = $this->historialpartidaService->registrar_historial_partida($datos);

            return response()->json([
                'estatus' => 'success',
                'code' => 200,
                'error' => null,
                'message' => "Se registro correctamente"
            ], 200);


        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }
}
