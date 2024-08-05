<?php

namespace App\Http\Controllers\ApiClient;

use App\Http\Controllers\Controller;
use App\Repositories\juegoRepository;
use Illuminate\Http\Request;
use Exception;

class JugadasController extends Controller
{
    private $juegoRepository;
    public function __construct( juegoRepository  $juegoRepository   )
    {
       // $this->middleware('auth:api');
        $this->juegoRepository = $juegoRepository;


    }



    public function get_ganador(Request $request)
    {
        try {

           return response()->json([
                'ganador'=>$this->juegoRepository->get_ganador($request)
            ], 200);

        } catch (Exception $e){
            return response()->json([
                'error'=>$e->getMessage(),
            ], 403);

        }

    }
}
