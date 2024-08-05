<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Repositories\UsuarioRepository;
use Inertia\Inertia;
use App\Models\User;
use Illuminate\Support\Str;

class UsuarioController extends Controller
{
    private $usuarioRepository;
    public function __construct(UsuarioRepository $usuarioRepository)
    {
        $this->usuarioRepository = $usuarioRepository;
    }

    public function index(){
        return Inertia::render('Admin/Usuario/index',['lista'=>$this->usuarioRepository->allp()]);
    }
    public function delete(Request $request)
    {
        $item= $this->usuarioRepository->first_key($request->id);
        $item->estado = 'inactivo';
        $item->update();
        return to_route('user.index');
    }
}
