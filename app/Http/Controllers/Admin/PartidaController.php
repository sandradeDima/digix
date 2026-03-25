<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\PartidaService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use mysql_xdevapi\Exception;
use App\Utils\RespuestaMensaje;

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
    public function historial()
    {
        try {
            return Inertia::render('Admin/Partida/HistorialPartida', []);
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => RespuestaMensaje::MENSAJE_ERROR,
                // 'message' => $th->getMessage()
            ], 500);
        }
    }
    public function partida_detalle($codigo)
    {
        try {

            $partida = $this->partidaService->first_codigo('codigo', $codigo);
            $mesa = $this->partidaService->obtener_info_mesa($partida->mesa_id);
            $data = $this->partidaService->obtener_info_partida_mesa_detalle($partida->mesa_id);

            return Inertia::render('Admin/Partida/PartidaDetalle', [
                'partida' => $partida,
                'mesa' => $mesa,
                'data' => $data
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => RespuestaMensaje::MENSAJE_ERROR,
                // 'message' => $th->getMessage()
            ], 500);
        }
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
                'message' => RespuestaMensaje::MENSAJE_ERROR,
                // 'message' => $th->getMessage()
            ], 500);
        }
    }
    public function filtrado_partidas($modalidad, $fecha_inicio, $fecha_fin)
    {
        try {
            $datos = $this->partidaService->filtrado_partidas($modalidad, $fecha_inicio, $fecha_fin);
            return response()->json([
                'estatus' => 'success',
                'code' => 200,
                'data' => $datos,
                'error' => null,
                'message' => ""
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
            $listaExcel = $resultados->getCollection()->toArray();

            return response()->json(
                [
                    'data' => $resultados,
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

    public function get_cartas_comunitarias_finalizadas(Request $request)
    {
        try {
            $datos = $this->partidaService->listarCartasComunitariasFinalizadas($request->partidaId);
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
    public function asignar_ganador(Request $request)
    {
        try {
            $partida_id = $request->partida_id;
            $jugador_id = $request->jugador_id;
            $accion = $request->accion;

            return $this->partidaService->asignarGanadorOQuitarGanador($partida_id, $jugador_id, $accion);
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }
    public function finalizar_partida(Request $request)
    {
        try {
            return $this->partidaService->finalizarPartidaCompleta($request->mesa_id);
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
