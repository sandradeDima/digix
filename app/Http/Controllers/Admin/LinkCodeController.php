<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\LinkCodeService;
use Illuminate\Http\Request;

class LinkCodeController extends Controller
{
    public function __construct(protected LinkCodeService $linkCodeService) {}
    public function generate(Request $request)
    {
        try {
            $code_device = $request->codigo_dispositivo;
            $code_table = $request->codigo_mesa;
            $code = $this->linkCodeService->generarCodigoVinculacion(3, $code_device, $code_table);
            return response()->json(['code' => $code]);
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }

    public function verify(Request $request)
    {
        try {
            $code = $request->input('code');
            return $this->linkCodeService->verificarCodigoVinculacion($code);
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
