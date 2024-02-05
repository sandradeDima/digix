<?php

namespace App\Http\Controllers;

use App\Models\Partida;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function getUser(Request $request){
        $userName = $request->get('username');
        $usuario = User::where('username', $userName)->first();
        return response()->json(['usuario' => $usuario]);
    }

    public function getPartidas(Request $request){
       $partidas = Partida::all();
        return response()->json(['partidas' => $partidas]);
    }


}
