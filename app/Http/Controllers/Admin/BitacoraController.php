<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Bitacora\BitacoraService;
use App\Utils\RespuestaMensaje;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BitacoraController extends Controller
{
      protected BitacoraService $bitacoraSrv;
     protected $rutaPaginaRaiz = 'Admin/Bitacora/';
         protected $nombreRuta = 'bitacora';
    public function __construct(BitacoraService $bitacoraSrv)
    {
        $this->bitacoraSrv = $bitacoraSrv;
    }

    
    public function index(){
   
        return Inertia::render($this->rutaPaginaRaiz.'index',[

                'mensaje' => RespuestaMensaje::MENSAJE_SATISFACTORIO
        ] );
    }

    public function paginar(Request $request)
    {
        $query = $this->bitacoraSrv->obtenerTodos();
        $resultados = $this->filtrarPaginadoQuery(
            $request,
            $query
        );
        $listaExcel =  $resultados->getCollection()->toArray();

        return response()->json(
            [
                'data' =>  $resultados,
                'listaExcel' => $listaExcel
            ]
        );
    }

}
