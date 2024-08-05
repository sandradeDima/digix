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
    // public function delete(Request $request)
    // {
    //     $item= $this->usuarioRepository->first_key($request->id);
    //     $item->estado = 'inactivo';
    //     $item->update();
    //     return to_route('user.index');
    // }
}
