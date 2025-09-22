<?php

namespace App\Http\Controllers\ApiClient;

use App\Http\Controllers\Controller;
use App\Repositories\HistorialPartidaRepository;
use App\Services\HistorialPartidaService;
use Illuminate\Http\Request;

class HistorialPartidaController extends Controller
{

     public function __construct(
        protected HistorialPartidaService $historialpartidaService,
    ) {
    
    }
  

       public function save_historial(Request $request)
    {
        try {

           
          $resp= $this->historialpartidaService->save_historial([
                    'partida_id'  => $request->partida_id,
                    'datos' => $request->data,
              
                ]);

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
