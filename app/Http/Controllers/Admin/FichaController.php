<?php

namespace App\Http\Controllers\Admin;

use App\Models\Ficha;
use App\Models\User;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Repositories\FichaRepository;

use Illuminate\Support\Str;

class FichaController extends Controller
{
    private $fichaRepository;
    public function __construct(FichaRepository $fichaRepository)
    {
        $this->fichaRepository = $fichaRepository;
    }

    public function index(){
        //return $this->fichaRepository->allp();
        return Inertia::render('Admin/Ficha/index',[
            'lista'=>$this->fichaRepository->allp()
        ]);
    }
    public function create()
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

}
