<?php

namespace App\Http\Controllers\ApiClient;

use App\Enums\Estado;
use App\Events\MatchUpdated;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Repositories\DispositivoRepository;
use App\Repositories\JugadoresPartidaRepository;
use App\Repositories\PartidaRepository;
use App\Repositories\SaldoRepository;
use App\Repositories\SillaRepository;
use App\Repositories\UsuarioDispositivoRepository;
use App\Services\MesaService;
use App\Services\PartidaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Laravel\Passport\Token;

class AuthController extends Controller
{
    public function __construct(
        protected PartidaRepository $partidaRepository,
        protected JugadoresPartidaRepository $jugadoresPartidaRepository,
        protected SillaRepository $sillaRepository,
        protected UsuarioDispositivoRepository $ususarioDispositivoRepository,
        protected DispositivoRepository $dispositivoRepository,
        protected MesaService $mesaService,
        protected SaldoRepository $saldoRepository,
        protected PartidaService $partidaService,
    ) {
        $this->middleware('auth:api', ['except' => ['login', 'register']]);
    }
    public function login(Request $request)
    {

        try {

            Log::info('[auth][login][start]', [
                'usuario' => $request->usuario,
                'codigo_dispositivo' => $request->codigo_dispositivo,
                'ip' => $request->ip(),
            ]);
            DB::beginTransaction();
            error_log("llega al login");

            $user = User::active()->where('username', '=', $request->usuario)->first();
            $codDevice = null;
            $codigo_dispositivo = $request->codigo_dispositivo;
            if (!$codigo_dispositivo) {
                error_log("error codigo dispositivo");
                Log::warning('[auth][login][validation_fail]', [
                    'usuario' => $request->usuario,
                    'reason' => 'codigo_dispositivo_missing',
                    'ip' => $request->ip(),
                ]);
                DB::rollBack();
                return response()->json([
                    'status' => 'error',
                    'code' => 200,
                    'message' => 'El código dispositivo es requerido.',
                    'data' => null
                ], 200);
            }
            error_log("llega al login 2");
            $codDevice = $request->codigo_dispositivo;
            $dispositivo = $this->dispositivoRepository->obtenerDispositivoPorCodigo($codDevice);

            if (!$dispositivo) {
                DB::rollBack();
                error_log("2nd error");
                Log::warning('[auth][login][validation_fail]', [
                    'usuario' => $request->usuario,
                    'codigo_dispositivo' => $codDevice,
                    'reason' => 'codigo_dispositivo_not_found',
                ]);
                return response()->json([
                    'status' => 'error',
                    'code' => 200,
                    'message' => 'El código dispositivo no coincide con ningun registro',
                    'data' => null
                ], 200);
            }
            error_log("llega al login 3");

            // if ($this->dispositivoRepository->dispositivoEnEstado($dispositivo->id, Estado::OCUPADO->value)) {
            //     DB::rollBack();
            //     return response()->json([
            //         'status' => 'error',
            //         'code' => 200,
            //         'message' => 'El dispositivo ya está en uso por otro jugador.',
            //         'data' => null,
            //     ], 200);
            // }

            $usuarioConectado = $this->ususarioDispositivoRepository->jugadorConectadoEnDispositivo(
                $dispositivo->id
            );

            if ($usuarioConectado !== null) {
                if ($usuarioConectado->user_id !== $user->id) {
                    Log::warning('[auth][login][validation_fail]', [
                        'usuario' => $request->usuario,
                        'codigo_dispositivo' => $codDevice,
                        'reason' => 'device_already_in_use_by_other_user',
                        'connected_user_id' => $usuarioConectado->user_id ?? null,
                        'requested_user_id' => $user->id ?? null,
                    ]);
                    return response()->json([
                        'status' => 'error',
                        'code' => 200,
                        'message' => 'Este dispositivo ya está en uso por otro jugador.',
                        'data' => null
                    ], 200);
                }
            }
            error_log("llega al login 4");

            if ($user !== null && Hash::check($request->password, $user->password) && $user->estado == "activo") {
                error_log("entra al if");
                Token::where('user_id', $user->id)
                    ->update(['revoked' => true]);
                $token = $user->createToken('app_digix')->accessToken;
                if ($codDevice !== null && $dispositivo) {
                    $userDispo = $this->ususarioDispositivoRepository->conectarUsurioDispositivo($user->id, $dispositivo->id);
                    if (!$userDispo) {
                        throw new \Exception('No se pudo conectar el usuario al dispositivo.');
                    }
                    $this->sillaRepository->cambiarEstadoSilla($dispositivo->id, Estado::OCUPADO->value);
                }
                $user_informacion = User::where('id', $user->id)
                    ->select('id', 'name', 'username', 'email', 'profile_photo_path')
                    ->withSum('saldo as saldo', 'saldo')->first();
                $saldo = $user_informacion->saldo ?? 0;
                $informacion = [
                    'id' => $user_informacion->id,
                    'name' => $user_informacion->name,
                    'username' => $user_informacion->username,
                    'email' => $user_informacion->email,
                    'saldo' => $saldo,
                    'profile_photo_path' => $user_informacion->profile_photo_path,

                ];


                //emitir evento logueado
                $mesa = $dispositivo->mesa;

                // ... código anterior (conectarUsuarioDispositivo y cambiarEstadoSilla)
                $this->sillaRepository->cambiarEstadoSilla($dispositivo->id, Estado::OCUPADO->value);

                // --- NUEVA LÓGICA: AGREGAR A PARTIDA ACTIVA EN ESPERA ---
                $mesa = $dispositivo->mesa;
                if ($mesa) {
                    $partidaActiva = $this->partidaService->partidaDisponibleParaIngreso($mesa->id);
                    $silla = $this->sillaRepository->obtenerSillaAsignadaDispositivo($mesa->id, $dispositivo->id);

                    if ($partidaActiva && $silla) {
                        $this->jugadoresPartidaRepository->crear([
                            'partida_id' => $partidaActiva->id,
                            'user_id' => $user->id,
                            'posicion_jugador_en_silla' => $silla->orden,
                            'monto_apuesta' => 0,
                            'estado_jugador' => Estado::SALA_ESPERA->value,
                            'es_turno' => false,
                            'es_ganador' => false,
                            'listo_siguiente_partida' => false,
                            'cronometro_activo' => false,
                            'time_banks_restantes_jugador' => 3
                        ]);
                    }
                }
                // --- FIN NUEVA LÓGICA ---

                DB::commit();

                $this->emitirMatchUpdatedMesaSeguro((int) ($mesa->id ?? 0));

                Log::info('[auth][login][success]', [
                    'user_id' => $user->id,
                    'mesa_id' => $mesa->id ?? null,
                    'codigo_dispositivo' => $codDevice,
                ]);
                return response()->json([
                    'status' => 'success',
                    "mesa_id" => $mesa->id,
                    'jugador' => $informacion,
                    'token' => $token,
                    'message' => 'Inicio de sesión exitoso - Bienvenido de nuevo, ' . $user->name . '!',
                ], 200);
            }
            error_log("llega al login 5");


            DB::rollBack();
            Log::warning('[auth][login][validation_fail]', [
                'usuario' => $request->usuario,
                'codigo_dispositivo' => $codDevice,
                'reason' => 'invalid_credentials_or_inactive_user',
                'user_exists' => !is_null($user),
                'user_estado' => $user->estado ?? null,
            ]);
            return response()->json([
                'error' => "Credenciales inválidas"
            ], 401);
        } catch (\Throwable $th) {
            //throw $th;
            DB::rollBack();
            // Log::error('[auth][login][exception]', [
            //     'usuario' => $request->usuario,
            //     'codigo_dispositivo' => $request->codigo_dispositivo,
            //     'exception' => get_class($th),
            //     'message' => $th->getMessage(),
            //     'file' => $th->getFile(),
            //     'line' => $th->getLine(),
            //     'trace' => array_slice(explode("\n", $th->getTraceAsString()), 0, 12),
            // ]);
            return response()->json([
                //'msg' => $th->getMessage(),
                'error_real' => $th->getMessage(),
                'linea' => $th->getLine(),
                'archivo' => $th->getFile(),
                'mensaje' => "Ha ocurrido un error inesperado"
            ], 500);
        }
    }



    public function logout(Request $request)
    {
        try {
            DB::beginTransaction();
            error_log("logout");
            $userId = $request->user()->id;

            //user nuevo no existe partida , crea la partida
            $userDispositivo = $this->ususarioDispositivoRepository->getUsuarioConectado($userId);
            if (!$userDispositivo) {
                error_log("no existe");
                DB::rollBack();
                return response()->json([
                    'status' => 'error',
                    'code' => 200,
                    'message' => 'Ups..! error inesperado de sesión',
                    'data' => null
                ], 200);
            }

            $dispositivo = $this->dispositivoRepository->first_key($userDispositivo->dispositivo_id);

            $silla_mesa = $this->sillaRepository->first_silla_dispositivo($dispositivo->id);
            $partida = $this->partidaRepository->first_partida($silla_mesa->mesa_id);



            $user_partida = null;
            if ($partida) {
                $user_partida = $this->jugadoresPartidaRepository->first_user_retirada_del_juego($partida->id, $userId);
            }

            //jugador que no se unió a ninguna partida
            if ($user_partida === null) {
                $this->ususarioDispositivoRepository->desconectarUsurioDispositivo($userDispositivo);
                $this->sillaRepository->cambiarEstadoSilla($dispositivo->id, Estado::DISPONIBLE->value);
                $request->user()->token()->revoke();
                error_log("exitoso");
                DB::commit();
                $this->emitirMatchUpdatedMesaSeguro((int) ($silla_mesa->mesa_id ?? 0));
                return response()->json([
                    'status' => 'success',
                    'code' => 200,
                    'message' => 'Cierre de sesión exitoso. ¡Hasta pronto, ' . $request->user()->name . '!',
                    'data' => null
                ]);
            }
            //jugador que esta en una partida
            $this->jugadoresPartidaRepository->retirarJugadorDePartida($user_partida);
            $cant_jugadores = $this->jugadoresPartidaRepository->count_jugadores_partida($partida->id);
            $this->ususarioDispositivoRepository->desconectarUsurioDispositivo($userDispositivo);
            $this->sillaRepository->cambiarEstadoSilla($dispositivo->id, Estado::DISPONIBLE->value);


            if ($cant_jugadores == 0) {

                $this->mesaService->cambiarEstadoMesa($silla_mesa->mesa_id, Estado::DISPONIBLE->value);
                $this->partidaRepository->cambiarEstadoDePartida(
                    $partida->id,
                    Estado::FINALIZADA->value,
                    Estado::CERRADO->value
                );
            }
            $request->user()->token()->revoke();


            DB::commit();
            $this->emitirMatchUpdatedMesaSeguro((int) ($silla_mesa->mesa_id ?? 0));
            return response()->json([
                'status' => 'success',
                'code' => 200,
                'message' => 'Cierre de sesión exitoso. ¡Hasta pronto, ' . $request->user()->name . '!',
                'data' => null
            ]);
        } catch (\Throwable $th) {
            error_log($th);
            DB::rollBack();
            //throw $th;
            return response()->json([
                'status' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage(),
                'data' => null
            ], 500);
        }
    }
    public function verificarToken()
    {
        return response()->json([
            "user" => auth("api")->user(),
            "message" => "afirmativo"
        ], 200);
    }

    private function emitirMatchUpdatedMesaSeguro(int $mesaId): void
    {
        if ($mesaId <= 0) {
            return;
        }

        try {
            // TODO(compat-rollout): temporary join/leave emission to keep legacy and unified clients synchronized.
            $snapshot = $this->partidaService->obtenerSnapshotActualMesa($mesaId);
            MatchUpdated::dispatch($mesaId, $snapshot);
            Log::info('[compat-rollout][auth][match_updated][emitted]', [
                'mesa_id' => $mesaId,
            ]);
        } catch (\Throwable $th) {
            Log::warning('[compat-rollout][auth][match_updated][fail]', [
                'mesa_id' => $mesaId,
                'error' => $th->getMessage(),
            ]);
        }
    }
}
