<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Cartas;
use Illuminate\Support\Str;

class CartaController extends Controller
{
    public function index(){
        return Inertia::render('Admin/Carta/index',['lista'=> Cartas::paginate(20)]);
    }

    public function listar(){
        return Inertia::render('Admin/Carta/index',[]);
    }

    public function paginar(Request $request)
    {
        $query = Cartas::query();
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
