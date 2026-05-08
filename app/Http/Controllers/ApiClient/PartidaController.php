<?php

namespace App\Http\Controllers\ApiClient;


use App\Http\Controllers\Controller;
use App\Models\HistorialPartida;
use App\Models\Partida;
use App\Models\User;
use App\Services\Configuracion\ConfiguracionService;
use App\Services\PartidaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use mysql_xdevapi\Exception;

class PartidaController extends Controller
{
    private const ACTION_MAP = [
        'fold' => [
            'type' => 'bet',
            'internal_action' => 'retirarse',
        ],
        'call' => [
            'type' => 'bet',
            'internal_action' => 'igualar',
        ],
        'raise' => [
            'type' => 'bet',
            'internal_action' => 'subir',
            'requires_monto' => true,
        ],
        'check' => [
            'type' => 'bet',
            'internal_action' => 'pasar',
        ],
        'all_in' => [
            'type' => 'bet',
            // Legacy assumption: current backend resolves all-in through existing "subir" flow.
            'internal_action' => 'subir',
        ],
        'usar_timebank' => [
            'type' => 'timebank',
        ],
        'comprar_timebank' => [
            'type' => 'buy_timebank',
        ],
        'listo_siguiente_partida' => [
            'type' => 'ready_next_round',
        ],
        'resolver_siguiente_partida' => [
            'type' => 'resolve_next_round',
        ],
    ];

    public function __construct(
        protected PartidaService $partidaService,
        protected ConfiguracionService $configuracionSrv,
    ) {
        $this->middleware('auth:api')->except(['get_partida_mesa_local', 'test_pusher', 'get_winner', 'emitir_evento']);
    }





    public function emitir_evento(Request $request)
    {
        try {
            $this->partidaService->emitir_evento(
                $request->canal_id,
                $request->evento_nombre,
                $request->evento_datos,
            );
            return response()->json([
                'status' => 'success',
                'code' => 200,
                'message' => 'Evento registrado correctamente!',
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function obtener_informacion_partida_actual(Request $request)
    {
        try {
            return $this->partidaService->obtenerInformacionPartidaActual();
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function enviar_informacion_partida(Request $request)
    {
        try {
            $this->partidaService->enviarInformacionPartida($request->mesa_id);
            return response()->json([
                'status' => 'success',
                'code' => 200,
                'message' => 'Información enviada correctamente!',
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function actualizar_informacion_partida(Request $request)
    {

        try {
            $data = json_decode($request->getContent());

            return $this->partidaService->actualizarInformacionPartida($data);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
    public function actualizar_apuesta_jugador(Request $request)
    {
        try {
            // return $request->all();
            return $this->partidaService->actualizarApuestaJugador($request->all());
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
    public function obtener_informacion_partida(Request $request)
    {
        try {
            return $this->partidaService->obtener_info_partida_mesa($request->mesa_id);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'code' => 500,
                'message' => 'An error occurred',
                'errors' => $e->getMessage()
            ], 500);
        }
    }

    public function accion(Request $request)
    {
        try {
            // TODO(compat-rollout): temporary logging for unified /accion migration.
            Log::info('[compat-rollout][accion][incoming]', [
                'mesa_id' => $request->mesa_id,
                'partida_id' => $request->partida_id,
                'jugador_id' => $request->jugador_id,
                'accion' => $request->accion,
                'monto' => $request->monto,
            ]);

            $historialPartida = new HistorialPartida([
                // 'mesa_id' => $request->mesa_id,
                'partida_id' => $request->partida_id,
                'datos' => json_encode($request->all()),
            ]);
            $historialPartida->save();

            $supportedActions = array_keys(self::ACTION_MAP);
            $validator = Validator::make($request->all(), [
                'mesa_id' => 'required|integer|min:1',
                'partida_id' => 'required|integer|min:1',
                'jugador_id' => 'nullable|integer|min:1',
                'accion' => 'required|string|in:' . implode(',', $supportedActions),
                'monto' => 'nullable|numeric|min:0',
                'metadata' => 'nullable|array',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'accion' => $request->accion,
                    'errors' => $validator->errors(),
                ], 422);
            }

            $payload = $validator->validated();
            $accionConfig = self::ACTION_MAP[$payload['accion']] ?? null;
            if ($accionConfig === null) {
                return response()->json([
                    'success' => false,
                    'accion' => $payload['accion'],
                    'message' => 'Acción no soportada.',
                ], 422);
            }

            // TODO(compat-rollout): temporary logging for action mapping validation.
            Log::info('[compat-rollout][accion][mapped]', [
                'accion' => $payload['accion'],
                'type' => $accionConfig['type'] ?? null,
                'internal_action' => $accionConfig['internal_action'] ?? null,
                'requires_monto' => $accionConfig['requires_monto'] ?? false,
            ]);

            $authUser = auth('api')->user();
            if (isset($payload['jugador_id']) && $authUser && (int) $payload['jugador_id'] !== (int) $authUser->id) {
                return response()->json([
                    'success' => false,
                    'accion' => $payload['accion'],
                    'message' => 'El jugador_id no coincide con el usuario autenticado.',
                ], 403);
            }

            $requestedMesaId = (int) $payload['mesa_id'];
            $partidaId = (int) $payload['partida_id'];
            $mesaId = $this->resolveMesaId($requestedMesaId, $partidaId);

            $montoValue = $payload['monto'] ?? null;
            $montoMissing = $montoValue === null || (is_string($montoValue) && trim($montoValue) === '');
            if (($accionConfig['requires_monto'] ?? false) && $montoMissing) {
                return response()->json([
                    'success' => false,
                    'accion' => $payload['accion'],
                    'message' => 'El campo monto es requerido para esta acción.',
                ], 422);
            }

            if ($payload['accion'] === 'check') {
                $payload['monto'] = 0;
            }

            if ($payload['accion'] === 'all_in' && $montoMissing) {
                if (!$authUser) {
                    return response()->json([
                        'success' => false,
                        'accion' => $payload['accion'],
                        'message' => 'No se pudo resolver el monto para all_in.',
                    ], 401);
                }
                $saldoInfo = User::get_saldo_user($authUser->id);
                $payload['monto'] = (float) ($saldoInfo->saldo_sum_saldo ?? 0);
            }

            $serviceResult = null;
            if ($accionConfig['type'] === 'timebank') {
                $serviceResult = $this->partidaService->utilizarTimeBankJugador($payload['partida_id']);
            } elseif ($accionConfig['type'] === 'buy_timebank') {
                $cantidadRaw = $payload['monto'] ?? ($payload['metadata']['cantidad'] ?? 1);
                $cantidad = (int) $cantidadRaw;
                if ($cantidad <= 0) {
                    $cantidad = 1;
                }
                $serviceResult = $this->partidaService->comprarTimeBankJugador($payload['partida_id'], $cantidad);
            } elseif ($accionConfig['type'] === 'ready_next_round') {
                $jugadorId = isset($payload['jugador_id']) ? (int) $payload['jugador_id'] : null;
                $serviceResult = $this->partidaService->marcarJugadorListoSiguientePartida($payload['partida_id'], $jugadorId);
            } elseif ($accionConfig['type'] === 'resolve_next_round') {
                $serviceResult = $this->partidaService->resolverEsperaSiguientePartida($payload['partida_id']);
            } else {
                $monto = (float) ($payload['monto'] ?? 0);
                $accionJugador = $accionConfig['internal_action'];
                $serviceResult = $this->partidaService->guardarApuestasJugador(
                    $monto,
                    $payload['partida_id'],
                    $accionJugador
                );
            }

            [$resultBody, $resultCode] = $this->normalizeResult($serviceResult);
            $status = strtolower((string) ($resultBody['status'] ?? ''));
            $isSuccess = $resultCode >= 200 && $resultCode < 300 && $status === 'success';

            if (!$isSuccess) {
                $httpStatus = $resultCode;
                if ($status === 'error' && $httpStatus === 200) {
                    $httpStatus = 422;
                }
                if ($httpStatus < 400) {
                    $httpStatus = 400;
                }
                return response()->json([
                    'success' => false,
                    'accion' => $payload['accion'],
                    'message' => $resultBody['message'] ?? 'No se pudo procesar la acción.',
                    'result' => $resultBody,
                ], $httpStatus);
            }

            try {
                $snapshot = $this->partidaService->obtenerSnapshotActualMesa($mesaId);
                // TODO(compat-rollout): temporary logging for snapshot generation after /accion.
                Log::info('[compat-rollout][accion][snapshot][ok]', [
                    'requested_mesa_id' => $requestedMesaId,
                    'mesa_id' => $mesaId,
                    'partida_id' => $partidaId,
                    'snapshot_keys' => array_keys((array) $snapshot),
                ]);
            } catch (\Throwable $snapshotError) {
                // TODO(compat-rollout): temporary logging for snapshot generation failures.
                Log::error('[compat-rollout][accion][snapshot][fail]', [
                    'requested_mesa_id' => $requestedMesaId,
                    'mesa_id' => $mesaId,
                    'partida_id' => $partidaId,
                    'error' => $snapshotError->getMessage(),
                ]);
                throw $snapshotError;
            }

            return response()->json([
                'success' => true,
                'accion' => $payload['accion'],
                'mesa_id' => $mesaId,
                // TODO(compat-rollout): keep both keys until all clients read a single canonical field.
                'snapshot' => $snapshot,
                'state' => $snapshot,
            ], 200);
        } catch (\Throwable $e) {
            Log::error('[compat-rollout][accion][exception]', [
                'mesa_id' => $request->mesa_id,
                'partida_id' => $request->partida_id,
                'jugador_id' => $request->jugador_id,
                'accion' => $request->accion,
                'monto' => $request->monto,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            return response()->json([
                'success' => false,
                'accion' => $request->accion,
                'message' => 'Error al procesar la acción.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function dealer_next_round(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'mesa_id' => 'required|integer|min:1',
                'partida_id' => 'required|integer|min:1',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'action' => 'next_round',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $payload = $validator->validated();
            $requestedMesaId = (int) $payload['mesa_id'];
            $partidaId = (int) $payload['partida_id'];
            $mesaId = $this->resolveMesaId($requestedMesaId, $partidaId);

            $snapshot = $this->partidaService->obtenerSnapshotActualMesa($mesaId);
            $currentStreet = strtolower((string) (
                $snapshot['partida']['ronda_actual']
                ?? $snapshot['mesa']['ronda_actual']
                ?? ''
            ));

            if ($currentStreet === 'pre_flop' || $currentStreet === 'pre-flop') {
                $currentStreet = 'preflop';
            }

            if ($currentStreet === 'river') {
                return response()->json([
                    'success' => true,
                    'action' => 'next_round',
                    'current_street' => 'river',
                    'next_street' => 'river',
                    'message' => 'No-op: la partida ya se encuentra en river.',
                ], 200);
            }

            $transitionMap = [
                'preflop' => ['nro_ronda' => 2, 'next_street' => 'flop'],
                'flop' => ['nro_ronda' => 3, 'next_street' => 'turn'],
                'turn' => ['nro_ronda' => 4, 'next_street' => 'river'],
            ];

            $transition = $transitionMap[$currentStreet] ?? null;
            if ($transition === null) {
                return response()->json([
                    'success' => false,
                    'action' => 'next_round',
                    'current_street' => $currentStreet,
                    'message' => 'No se pudo determinar la calle actual para avanzar ronda.',
                ], 422);
            }

            $serviceResult = $this->partidaService->listarCartasComunitarias(
                $partidaId,
                $transition['nro_ronda'],
                $mesaId,
                false
            );

            [$resultBody, $resultCode] = $this->normalizeResult($serviceResult);
            $status = strtolower((string) ($resultBody['status'] ?? ''));
            $isSuccess = $resultCode >= 200 && $resultCode < 300 && $status === 'success';

            if (!$isSuccess) {
                $httpStatus = $resultCode >= 400 ? $resultCode : 422;
                return response()->json([
                    'success' => false,
                    'action' => 'next_round',
                    'current_street' => $currentStreet,
                    'next_street' => $transition['next_street'],
                    'message' => $resultBody['message'] ?? 'No se pudo avanzar a la siguiente ronda.',
                    'result' => $resultBody,
                ], $httpStatus);
            }

            // MatchUpdated is emitted by existing listarCartasComunitarias flow after successful state mutation.
            return response()->json([
                'success' => true,
                'action' => 'next_round',
                'current_street' => $currentStreet,
                'next_street' => $transition['next_street'],
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'action' => 'next_round',
                'message' => 'Error al avanzar la siguiente ronda.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function dealer_determine_winner(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'mesa_id' => 'required|integer|min:1',
                'partida_id' => 'required|integer|min:1',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'action' => 'determine_winner',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $payload = $validator->validated();
            $requestedMesaId = (int) $payload['mesa_id'];
            $partidaId = (int) $payload['partida_id'];
            $mesaId = $this->resolveMesaId($requestedMesaId, $partidaId);

            $serviceResult = $this->partidaService->determinarGanadoresPartida($partidaId, $mesaId);
            [$resultBody, $resultCode] = $this->normalizeResult($serviceResult);
            $status = strtolower((string) ($resultBody['status'] ?? ''));
            $isSuccess = $resultCode >= 200 && $resultCode < 300 && $status === 'success';

            if (!$isSuccess) {
                $httpStatus = $resultCode >= 400 ? $resultCode : 422;
                return response()->json([
                    'success' => false,
                    'action' => 'determine_winner',
                    'message' => $resultBody['message'] ?? 'No se pudo determinar ganadores.',
                    'result' => $resultBody,
                ], $httpStatus);
            }

            // MatchUpdated is emitted by existing service flow after successful persistence.
            return response()->json([
                'success' => true,
                'winners' => $resultBody['winners'] ?? [],
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'action' => 'determine_winner',
                'message' => 'Error al determinar ganadores.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function dealer_restart_partida(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'mesa_id' => 'required|integer|min:1',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'action' => 'restart_partida',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $payload = $validator->validated();
            $mesaId = (int) $payload['mesa_id'];

            $serviceResult = $this->partidaService->reiniciarIniciarPartida($mesaId);
            [$resultBody, $resultCode] = $this->normalizeResult($serviceResult);
            $status = strtolower((string) ($resultBody['status'] ?? ''));
            $isSuccess = $resultCode >= 200 && $resultCode < 300 && $status === 'success';

            if (!$isSuccess) {
                $httpStatus = $resultCode >= 400 ? $resultCode : 422;
                return response()->json([
                    'success' => false,
                    'action' => 'restart_partida',
                    'message' => $resultBody['message'] ?? 'No se pudo reiniciar la partida.',
                    'result' => $resultBody,
                ], $httpStatus);
            }

            // MatchUpdated is emitted by existing reiniciarIniciarPartida flow after successful mutation.
            return response()->json([
                'success' => true,
                'action' => 'restart_partida',
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'action' => 'restart_partida',
                'message' => 'Error al reiniciar la partida.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    private function normalizeResult($result): array
    {
        if ($result instanceof JsonResponse) {
            return [$result->getData(true) ?? [], $result->getStatusCode()];
        }

        if (is_array($result)) {
            $code = (int) ($result['code'] ?? 200);
            return [$result, $code > 0 ? $code : 200];
        }

        return [['status' => 'error', 'message' => 'Respuesta no válida del servicio.'], 500];
    }

    private function resolveMesaId(int $requestedMesaId, int $partidaId): int
    {
        try {
            $mesaIdFromPartida = (int) (Partida::where('id', $partidaId)->value('mesa_id') ?? 0);
            if ($mesaIdFromPartida > 0) {
                if ($requestedMesaId !== $mesaIdFromPartida) {
                    // TODO(compat-rollout): remove once clients send only canonical mesa_id for /accion.
                    Log::warning('[compat-rollout][accion][mesa_id_mismatch]', [
                        'requested_mesa_id' => $requestedMesaId,
                        'resolved_mesa_id' => $mesaIdFromPartida,
                        'partida_id' => $partidaId,
                    ]);
                }
                return $mesaIdFromPartida;
            }
        } catch (\Throwable $e) {
            Log::warning('[compat-rollout][accion][resolve_mesa_fail]', [
                'requested_mesa_id' => $requestedMesaId,
                'partida_id' => $partidaId,
                'error' => $e->getMessage(),
            ]);
        }

        return $requestedMesaId;
    }

    public function crear_partida($mesa_id)
    {
        try {
            return $this->partidaService->crearPartida($mesa_id);
        } catch (\Exception $e) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }


    public function get_cartas_preflop_user($partidaId, $userId)
    {
        try {
            return $this->partidaService->listarCartasPreflopUsuario($partidaId, $userId);
        } catch (\Exception $e) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }











}
