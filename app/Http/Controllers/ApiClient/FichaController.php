<?php

namespace App\Http\Controllers\ApiClient;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Repositories\FichaRepository;
use Exception;

class FichaController extends Controller
{
    private $fichaRepository;
    public function __construct(fichaRepository  $fichaRepository   )
    {
        $this->fichaRepository = $fichaRepository;
    }

    public function get_fichas(){
    try {
        $user_id= auth()->user()->id;
        if($user_id){
            $fichas= $this->fichaRepository->get_ficha_user($user_id);
            return response()->json([
                'status' => 'success',
                'code'=>200,
                'message' => 'Dato recuperado exitosamente!',
                'data' => $fichas,
            ], 200);
        }
    } catch (\Throwable $th) {
        //throw $th;
        return response()->json([
            'estatus'=>'error',
            'code'=>500,
            'error' => 'Ocurrió un error',
            'message' => $th->getMessage()
        ], 500);
    }
       
    }
}
