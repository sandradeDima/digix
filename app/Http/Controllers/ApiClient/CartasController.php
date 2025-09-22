<?php

namespace App\Http\Controllers\ApiClient;

use App\Http\Controllers\Controller;
use App\Services\CartaService;

class CartasController extends Controller
{
    public function __construct(protected CartaService $cartaService)
    {
        $this->middleware('auth:api');
    }

    public function getCartas()
    {
        try {
            $cartas = $this->cartaService->all();
            return response()->json(['cartas' => $cartas]);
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
