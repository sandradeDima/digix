<?php

namespace App\Http\Controllers\ApiClient;

use App\Http\Controllers\Controller;
use App\Services\FichaService;
use Illuminate\Http\Request;

class FichaController extends Controller
{
    public function __construct(
        protected FichaService $fichaService
    ) {}
    public function get_saldo()
    {
        try {
            return $this->fichaService->obtenerSaldo();
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }

    public function get_fichas()
    {
        try {
            return $this->fichaService->obtenerFichas();
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }
    public function create_ficha(Request $request)
    {
        try {
            return $this->fichaService->crearFicha($request->valor_ficha);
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
            return $this->fichaService->obtenerGanador($request->partida_id);
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }
    public function actualizar_bote(Request $request)
    {
        try {
            return $this->fichaService->actualizarBote($request->ronda_id);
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
