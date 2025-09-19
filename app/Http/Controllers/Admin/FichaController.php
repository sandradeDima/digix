<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ficha;
use App\Services\FichaService;
use App\Services\UsuarioService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class FichaController extends Controller
{
    private $fichaRepository;
    public function __construct(
        protected FichaService $fichaService,
        protected UsuarioService $usuarioService,
    ) {}

    public function index()
    {
        try {
            $todos = $this->fichaService->allp();
            return Inertia::render('Admin/Ficha/index', [
                'lista' => $todos
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }
    public function create()
    {
        try {
            $users = $this->usuarioService->listarPorAtributos([
                ["rol", "=", 'jugador']
            ]);
            return Inertia::render('Admin/Ficha/nuevo', [
                'users' => $users
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }
    public function store(Request $request)
    {
        try {
            $item = new Ficha();
            $item->valor = $request->valor;
            $item->user_id = $request->user_id;
            $this->fichaService->save($item);
            return to_route('ficha.index');
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }
    public function delete(Request $request)
    {
        try {
            $item = $this->fichaRepository->first_key($request->id);
            $this->fichaService->delete($item);
            return to_route('ficha.index');
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }
}
