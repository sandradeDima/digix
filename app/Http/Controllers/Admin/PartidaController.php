<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\PartidaService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use mysql_xdevapi\Exception;

class PartidaController extends Controller
{
    public function __construct(
        protected PartidaService $partidaService
    ) {
        $this->middleware('auth:sanctum');
        $this->middleware('admin');
    }
   public function listar()
    {
        return Inertia::render('Admin/Partida/index', []);
    }
    public function iniciar_partida(Request $request)
    {
        try {
            $datos = $this->partidaService->iniciarPartidaPorId($request->mesa_id);
            return response()->json($datos, 200);
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }
    public function filtrado_partidas($modalidad,$fecha_inicio,$fecha_fin)
    {
        try {
            $datos = $this->partidaService->filtrado_partidas($modalidad,$fecha_inicio,$fecha_fin);
            return response()->json([
                'estatus' => 'success',
                'code' => 200,
                'data' => $datos,
                'error' => null,
                'message' =>  ""
            ], 200);
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }

      public function paginar(Request $request)
    {
        try {
            $query = $this->partidaService->obtenerTodos();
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
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }

    public function reiniciar_y_iniciar_partida(Request $request)
    {
        try {
            $datos = $this->partidaService->reiniciarIniciarPartida($request->mesa_id);
            return response()->json($datos, 200);
        } catch (\Throwable $th) {

            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Error al reiniciar partida',
                'message' => $th->getMessage()
            ], 500);
        }
    }

    public function pausar_partida(Request $request)
    {
        try {

            $datos = $this->partidaService->pausarPartida($request->mesa_id);
            return response()->json($datos, 200);
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }
    public function continuar_partida(Request $request)
    {
        try {
            $datos = $this->partidaService->continuarPartida($request->mesa_id);
            return response()->json($datos, 200);
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }
    public function crear_partida(Request $request)
    {
        try {
            $datos = $this->partidaService->crearPartida($request->mesa_id);
            return response()->json($datos, 200);
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }

    public function get_cartas_comunitarias(Request $request)
    {
        try {

            $datos = $this->partidaService->listarCartasComunitarias($request->partida_id, $request->nro_ronda, $request->mesa_id, $request->estadoFinal);
            return response()->json($datos, 200);
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }
    public function get_ganador2(Request $request)
    {
        try {
            $datos = $this->partidaService->obtenerGanador2($request->partida_id, $request->mesa_id);
            return response()->json($datos, 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'success',
                'code' => 500,
                'message' => 'Ganador del juego, revisado y no seleccionado correctamente.!',
            ], 200);
        }
    }
    public function get_cartas_comunitarias_finalizadas(Request $request)
    {
        try {
            $datos = $this->partidaService->listarCartasComunitariasFinalizadas($request->partida_id);
            return response()->json($datos, 200);
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }
    public function designarGanador(Request $request)
    {
        try {
            $datos = $this->partidaService->designarGanador($request->partidaId, $request->userId);
            return response()->json($datos, 200);
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }

    public function get_botes_partida(Request $request)
    {

        try {
            $datos = $this->partidaService->listarBotesPartida($request->partida_id);
            return response()->json($datos, 200);
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }

    public function determinar_ganador_bote(Request $request)
    {

        try {
            $datos = $this->partidaService->determinarGanadorBote($request->partida_id, $request->pot_id);
            return response()->json($datos, 200);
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
