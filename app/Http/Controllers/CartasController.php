<?php

namespace App\Http\Controllers;

use App\Models\Cartas;
use Illuminate\Http\Request;

class CartasController extends Controller
{

    public function getCartas() {

       $cartas= Cartas::all();

        return response()->json(['cartas' => $cartas]);
    }
}
