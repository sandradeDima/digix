<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\PartidaService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use mysql_xdevapi\Exception;
use App\Utils\RespuestaMensaje;
use Illuminate\Support\Facades\Log;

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

    public function get_snapshot_mesa(Request $request)
    {
        try {
            $mesaId = (int) $request->mesa_id;
            Log::info('[admin][mesa_snapshot][request]', [
                'mesa_id' => $mesaId,
            ]);

            $snapshot = $this->partidaService->obtener_info_partida_mesa($mesaId);

            Log::info('[admin][mesa_snapshot][ok]', [
                'mesa_id' => $mesaId,
                'has_partida' => !empty($snapshot['partida'] ?? null),
            ]);

            return response()->json([
                'status' => 'success',
                'code' => 200,
                'snapshot' => $snapshot,
            ], 200);
        } catch (\Throwable $th) {
            Log::error('[admin][mesa_snapshot][exception]', [
                'mesa_id' => (int) $request->mesa_id,
                'error' => $th->getMessage(),
            ]);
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
    public function asignar_ganador_bote(Request $request)
    {
        try {
            $partidaId = (int) $request->partida_id;
            $potId = (int) $request->pot_id;
            $userId = (int) $request->user_id;
            $userIdsRaw = $request->input('user_ids', []);
            $userIds = collect(is_array($userIdsRaw) ? $userIdsRaw : [$userIdsRaw])
                ->map(fn($id) => (int) $id)
                ->filter(fn($id) => $id > 0)
                ->unique()
                ->values()
                ->all();
            $mesaId = (int) $request->mesa_id;
            $jugada = $request->jugada;
            $cartasFinales = $request->cartas_finales ?? [];
            $replaceExisting = filter_var($request->replace_existing, FILTER_VALIDATE_BOOLEAN);
            $montoGanado = $request->filled('monto_ganado') ? (int) $request->monto_ganado : null;

            Log::info('[admin][asignar_ganador_bote][start]', [
                'mesa_id' => $mesaId,
                'partida_id' => $partidaId,
                'pot_id' => $potId,
                'user_id' => $userId,
                'user_ids' => $userIds,
                'replace_existing' => $replaceExisting,
                'cartas_finales_count' => is_array($cartasFinales) ? count($cartasFinales) : 0,
                'monto_ganado' => $montoGanado,
            ]);

            if (!empty($userIds)) {
                $datos = $this->partidaService->asignarEmpateBoteManual(
                    $partidaId,
                    $potId,
                    $userIds,
                    $mesaId,
                    $jugada,
                    $replaceExisting
                );
            } else {
                $datos = $this->partidaService->asignarGanadorBoteManual(
                    $partidaId,
                    $potId,
                    $userId,
                    $mesaId,
                    $jugada,
                    is_array($cartasFinales) ? $cartasFinales : [],
                    $replaceExisting,
                    $montoGanado
                );
            }

            Log::info('[admin][asignar_ganador_bote][ok]', [
                'mesa_id' => $mesaId,
                'partida_id' => $partidaId,
                'pot_id' => $potId,
                'user_id' => $userId,
                'user_ids_count' => count($userIds),
                'response_type' => is_object($datos) ? get_class($datos) : gettype($datos),
            ]);

            // PartidaService already returns a JsonResponse via RespuestaHelper.
            return $datos;
        } catch (\Throwable $th) {
            Log::error('[admin][asignar_ganador_bote][exception]', [
                'mesa_id' => (int) $request->mesa_id,
                'partida_id' => (int) $request->partida_id,
                'pot_id' => (int) $request->pot_id,
                'user_id' => (int) $request->user_id,
                'user_ids' => $request->input('user_ids', []),
                'error' => $th->getMessage(),
                'file' => $th->getFile(),
                'line' => $th->getLine(),
            ]);
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }
    public function repartir_saldos(Request $request)
    {
        try {
            $partidaId = (int) $request->partida_id;
            $mesaId = (int) $request->mesa_id;
            Log::info('[admin][repartir_saldos][start]', [
                'mesa_id' => $mesaId,
                'partida_id' => $partidaId,
            ]);
            $datos = $this->partidaService->repartirSaldosGanadoresPartida($partidaId, $mesaId);
            Log::info('[admin][repartir_saldos][ok]', [
                'mesa_id' => $mesaId,
                'partida_id' => $partidaId,
                'response_type' => is_object($datos) ? get_class($datos) : gettype($datos),
            ]);
            return $datos;
        } catch (\Throwable $th) {
            Log::error('[admin][repartir_saldos][exception]', [
                'mesa_id' => (int) $request->mesa_id,
                'partida_id' => (int) $request->partida_id,
                'error' => $th->getMessage(),
                'file' => $th->getFile(),
                'line' => $th->getLine(),
            ]);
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

    public function avanzar_ronda_nueva(Request $request)
    {
        try {
            return $this->partidaService->avanzarRonda($request->mesa_id);
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }
    public function ejecutar_timer_jugador_turno(Request $request)
    {
        try {
            return $this->partidaService->ejecutarTimerJugadorTurno($request->mesa_id);
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }
    public function pasar_turno_jugador(Request $request)
    {
        try {
            return $this->partidaService->pasarTurnoJugador($request->mesa_id);
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }
    public function retroceder_turno_jugador(Request $request)
    {
        try {
            return $this->partidaService->retrocederTurnoJugador($request->mesa_id);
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
