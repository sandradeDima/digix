<?php

namespace App\Http\Controllers\ApiClient;

use App\Http\Controllers\Controller;
use App\Services\LinkCodeService;
use Illuminate\Http\Request;


class LinkCodeController extends Controller
{
    public function __construct(
        protected LinkCodeService $linkCodeService
    ) {}

    public function  verify(Request $request)
    {
        try {
            error_log("llega al verify");
            $code = $request->input('code');
            $code_device = $request->input('code_device');
            return $this->linkCodeService->verificarVinculacionDispositivo($code, $code_device);
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }

    public function get_mesa_vinculado(Request $request)
    {
        try {
            $code_device = $request->input('codigo_dispositivo');
            return $this->linkCodeService->obtenerMesaVinculado($code_device);
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }
    public function desvincular_dispositivo(Request $request)
    {
        try {
            $code_device = $request->input('codigo_dispositivo');
            return $this->linkCodeService->desvincularDispositivo($code_device);
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }

    public function verify_is_vinculado(Request $request)
    {
        try {
            $code_device = $request->input('codigo_dispositivo');
            return $this->linkCodeService->verificarCodigoDispositivo($code_device);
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
