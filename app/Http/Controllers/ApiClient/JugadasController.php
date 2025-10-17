<?php

namespace App\Http\Controllers\ApiClient;

use App\Http\Controllers\Controller;
use App\Services\JuegoService;
use Exception;
use Illuminate\Http\Request;

class JugadasController extends Controller
{
    public function __construct(protected JuegoService $juegoService)
    {
        // $this->middleware('auth:api');

    }
    public function get_ganador2(Request $request)
    {
        try {
            return $this->juegoService->obtenerGanador2($request->partida_id);
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }
    public function get_ganador(Request $request)
    {
        try {
            return response()->json([
                'ganador' => $this->juegoService->obtenerGanador($request)
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 403);
        }
    }
 
}
