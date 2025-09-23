<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DefaultRowState;
use App\Http\Controllers\Controller;
use App\Http\Requests\MotivoRetiroRequest;
use App\Services\Configuracion\ConfiguracionService;
use App\Services\Motivo\MotivoService;
use App\Utils\RespuestaMensaje;
use Exception;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Throwable;

class MotivoController extends Controller
{

    protected $rutaPaginaRaiz = 'Admin/Configuraciones/Motivos/';
    protected $nombreRuta = 'motivos';
    public function __construct(
        protected MotivoService $motivoServicio,
        protected ConfiguracionService $configuracionServicio
    ) {}

    public function index(Request $request)
    {
        return Inertia::render($this->rutaPaginaRaiz . 'index', [
            'mensaje' => RespuestaMensaje::MENSAJE_SATISFACTORIO,
        ]);
    }
    public function listar($tipo )
    {
          return response()->json(
                [
                    'data' =>  $this->motivoServicio->listar($tipo),
                  
                ]
            );
    }

    public function paginar(Request $request)
    {
        try {
            $query = $this->motivoServicio->obtenerTodos();
            $resultados = $this->filtrarPaginadoQuery(
                $request,
                $query
            );
            $listaExcel =  $resultados->getCollection()->toArray();

            return response()->json(
                [
                    'data' =>  $resultados,
                    'listaExcel' => $listaExcel
                ]
            );
        } catch (Throwable $e) {
            dd($e->getMessage());
            return response()->json([
                'mensaje' => RespuestaMensaje::MENSAJE_ERROR,
                'dato' => "",
                'error' => $e->getMessage(),
                'estado' => 'error'
            ], $e->getCode());
        }
    }
    public function create()
    {
        return Inertia::render($this->rutaPaginaRaiz . 'nuevo', [
            'datos' => [
                'motivo' => null
            ]
        ]);
    }
    public function edit($slug)
    {
        try {
            $motivo = $this->motivoServicio->get_model_slug($slug);

            if (empty($motivo)) {
                return back()->withErrors('Motivo no encontrado');
            }

            return Inertia::render($this->rutaPaginaRaiz . 'editar', [
                'datos' => [
                    'motivo' => $motivo
                ]
            ]);
        } catch (Throwable $e) {
            dd($e->getMessage());
            return response()->json([
                'mensaje' => RespuestaMensaje::MENSAJE_ERROR,
                'dato' => "",
                'error' => $e->getMessage(),
                'estado' => 'error'
            ], $e->getCode());
        }
    }
    public function store(MotivoRetiroRequest $request)
    {
        try {
            $data  = request()->only('descripcion','tipo');
            $data['estado'] = DefaultRowState::Activo;
            $this->motivoServicio->guardar($data);

            return to_route($this->nombreRuta . '.index', ['mensaje' => RespuestaMensaje::MENSAJE_SATISFACTORIO]);
        } catch (Throwable $e) {
            dd($e->getMessage());
            return response()->json([
                'mensaje' => RespuestaMensaje::MENSAJE_ERROR,
                'dato' => "",
                'error' => $e->getMessage(),
                'estado' => 'error'
            ], $e->getCode());
        }
    }
    public function update(Request $request)
    {
        try {
            $motivo = $request->only('id', 'descripcion','tipo');
            $motivo['slug'] = $motivo['descripcion'];
            if ($request->exists('estado')) {
                $motivo['estado'] = $request->get('estado');
            }

            $marca = $this->motivoServicio->actualizar($motivo['id'], $motivo);
            return to_route($this->nombreRuta . '.index', ['mensaje' => RespuestaMensaje::MENSAJE_SATISFACTORIO]);
        } catch (Exception $e) {
            return response()->json([
                'mensaje' => RespuestaMensaje::MENSAJE_ERROR,
                'error' => $e->getMessage(),
                'dato' => "",
                'estado' => 'error'
            ], $e->getCode());
        }
    }
    public function delete(Request $request)
    {
        try {
            $this->motivoServicio->eliminar($request->get('id'));

            return back()->with([
                'mensaje' => RespuestaMensaje::MENSAJE_SATISFACTORIO,
                'estado' => RespuestaMensaje::OK
            ]);
        } catch (Throwable $e) {
            dd($e->getMessage());
            return response()->json([
                'mensaje' => RespuestaMensaje::MENSAJE_ERROR,
                'dato' => "",
                "error" => $e->getMessage(),
                'estado' => 'error'
            ], $e->getCode());
        }
    }
}
