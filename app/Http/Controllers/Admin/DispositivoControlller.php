<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\DispositivoRequest;
use App\Models\Dispositivo;
use App\Services\DispositivoService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DispositivoControlller extends Controller
{
    public function __construct(
        protected DispositivoService $dispositivoService,
    ) {
        $this->middleware('auth:sanctum');
        $this->middleware('admin');
    }
    public function index()
    {
        try {
            $todos = $this->dispositivoService->obtenerTodosPaginado();
            return Inertia::render('Admin/Dispositivo/index', ['lista' => $todos]);
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }
    public function listar()
    {
        return Inertia::render('Admin/Dispositivo/index', []);
    }
    public function paginar(Request $request)
    {
        try {
            $query = $this->dispositivoService->obtenerTodos();
            $resultados = $this->filtrarPaginadoQuery(
                $request,
                $query
            );
            $listaExcel =  $resultados->getCollection()->toArray();

            /*$resultados = $this->mesaRepository->allp();
            $listaExcel =  $resultados->items();*/
            return response()->json(
                [
                    'data' =>  $resultados,
                    'listaExcel' => $listaExcel
                ]
            );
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
        return Inertia::render('Admin/Dispositivo/nuevo');
    }
    public function store(DispositivoRequest $request)
    {
        try {
            $item = new Dispositivo();
            $item->codigo_dispositivo = $request->codigo_dispositivo;
            $item->nombre = $request->nombre;
            $this->dispositivoService->save($item);

            return to_route('dispositivo.listar');
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }
    public function edit($slug)
    {
        try {
            $dispositivo = $this->dispositivoService->first_slug($slug);
            return Inertia::render('Admin/Dispositivo/editar', ['dispositivo' => $dispositivo]);
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }
    public function update(DispositivoRequest $request)
    {
        try {
            $item = Dispositivo::find($request->id);
            $item->codigo_dispositivo = $request->codigo_dispositivo;
            $item->nombre = $request->nombre;
            $this->dispositivoService->update($item);

            return to_route('dispositivo.listar');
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

            $this->dispositivoService->eliminar($request->id);

            return to_route('dispositivo.listar');
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }
    public function desvincular_dispositivo(Request $request)
    {
        try {
            $this->dispositivoService->desvincular($request->id);

            return to_route('dispositivo.listar');
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }
    public function get_inactivo()
    {
        try {
            $inactivos = $this->dispositivoService->all_inactive_p();
            return Inertia::render('Admin/Dispositivo/Partials/dispositivoInactivo', ['lista' => $inactivos]);
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }
    public function activate(Request $request)
    {
        try {
            $this->dispositivoService->activar($request->id);

            return to_route('dispositivo.listar');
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
