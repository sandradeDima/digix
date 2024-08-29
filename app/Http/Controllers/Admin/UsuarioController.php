<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Repositories\UsuarioRepository;
use App\Http\Requests\UsuarioRequest;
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
    public function create()
    {
        $numb= $this->generateNumericPassword(3);
        $passw = 'digix'.$numb;
        return Inertia::render('Admin/Usuario/nuevo',['passw'=>$passw]);
    }
    public function generateNumericPassword($length = 10)
    {
        $numericPassword = '';
        for ($i = 0; $i < $length; $i++) {
            $numericPassword .= random_int(0, 9);
        }
        return $numericPassword;
    }
    public function store(UsuarioRequest $request)
    {
        $item= new User();
        $item->name = $request->name;
        $item->username = $request->username;
        $item->email = $request->email;
        $item->password = bcrypt($request->password);
        $item->save();
        return to_route('user.index');
    }
    public function edit($id)
    {
        $user=User::find($id);
        return Inertia::render('Admin/Usuario/editar',['usuario'=>$user]);
    }
  
    public function update(UsuarioRequest $request)
    {
        $item= User::find($request->id);
        $item->name = $request->name;
        $item->username = $request->username;
        $item->email = $request->email;
        if($request->password){
            $item->password=  bcrypt($request->password);
        }

        $item->update();
        return to_route('user.index');
    }
    public function eliminar(Request $request){
        $item= User::find($request->id);
        $item->estado= 'inactivo';
        $item->update();
        return to_route('user.index');
    }



}
