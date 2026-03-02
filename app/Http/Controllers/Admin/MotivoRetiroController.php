<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Repositories\MotivoRetiroRepository;
use Illuminate\Http\Request;
use Inertia\Inertia;
class MotivoRetiroController extends Controller
{
  private $motivoRetiroRepository;
    public function __construct(MotivoRetiroRepository $motivoRetiroRepository)
    {
        $this->motivoRetiroRepository = $motivoRetiroRepository;
    }

    public function index(){
        //return $this->fichaRepository->allp();
        return Inertia::render('Admin/Ficha/index',[
            'lista'=>$this->motivoRetiroRepository->allp()
        ]);
    }
  
  /*  public function create()
    {
        $users= User::active()->where('rol','jugador')->get();
        return Inertia::render('Admin/Ficha/nuevo',[
            'users'=>$users
        ]);
    }
    public function store(Request $request)
    {
        $item= new Ficha();
        $item->valor = $request->valor;
        $item->user_id = $request->user_id;
        $item->save();
        return to_route('ficha.index');
    }

    public function delete(Request $request)
    {
        $item= $this->fichaRepository->first_key($request->id);
        $item->delete();
        return to_route('ficha.index');
    }

    */
}
