<?php

namespace App\Http\Controllers\ApiClient;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Cartas;

class CartasController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:api');
    }

    public function getCartas() {

        $cartas= Cartas::all();
        return response()->json(['cartas' => $cartas]);
    }

}
