<?php

namespace App\Http\Controllers\ApiClient;

use App\Enums\Estado;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Repositories\DispositivoRepository;
use App\Repositories\JugadoresPartidaRepository;
use App\Repositories\MesaRepository;
use App\Repositories\PartidaRepository;
use App\Repositories\SaldoRepository;
use App\Repositories\SillaRepository;
use App\Repositories\UsuarioDispositivoRepository;
use App\Services\PartidaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Laravel\Passport\Token;

class AuthController extends Controller
{
    public function __construct(
        protected PartidaRepository $partidaRepository,
        protected JugadoresPartidaRepository $jugadoresPartidaRepository,
        protected SillaRepository $sillaRepository,
        protected UsuarioDispositivoRepository $ususarioDispositivoRepository,
        protected  DispositivoRepository $dispositivoRepository,
        protected  MesaRepository $mesaRepository,
        protected  SaldoRepository $saldoRepository,
        protected PartidaService $partidaService,
    ) {
        $this->middleware('auth:api', ['except' => ['login', 'register']]);
    }
    public function login(Request $request)
    {
        try {
            DB::beginTransaction();

            error_log("login");
            $user = User::active()->where('username', '=', $request->usuario)->first();
            error_log($user);
            $codDevice = null;
            $codigo_dispositivo = $request->codigo_dispositivo;
            if (!$codigo_dispositivo) {
                DB::rollBack();
                return response()->json([
                    'status' => 'error',
                    'code' => 200,
                    'message' => 'El código dispositivo es requerido.',
                    'data' => null
                ], 200);
            }
            $codDevice = $request->codigo_dispositivo;
            error_log($codDevice);
            $dispositivo = $this->dispositivoRepository->obtenerDispositivoPorCodigo($codDevice);
            if (!$dispositivo) {
                error_log("no existe");
                DB::rollBack();
                return response()->json([
                    'status' => 'error',
                    'code' => 200,
                    'message' => 'El código dispositivo no coincide con ningun registro',
                    'data' => null
                ], 200);
            }

            // if ($this->dispositivoRepository->dispositivoEnEstado($dispositivo->id, Estado::OCUPADO->value)) {
            //     DB::rollBack();
            //     return response()->json([
            //         'status' => 'error',
            //         'code' => 200,
            //         'message' => 'El dispositivo ya está en uso por otro jugador.',
            //         'data' => null,
            //     ], 200);
            // }

            if($this->ususarioDispositivoRepository->usuarioConectadoEnDispositivo($user->id, $dispositivo->id) === null){
                return response()->json([
                    'status' => 'error',
                    'code' => 200,
                    'message' => 'Existe usuario conectado a este dispositivo ya está en uso por otro jugador.',
                    'data' => null,
                ], 200);
            }


            if ($user !== null && Hash::check($request->password, $user->password) && $user->estado == "activo") {
                error_log("Entra al login despues de password");
                Token::where('user_id', $user->id)
                    ->update(['revoked' => true]);
                error_log("llega antes de token");
                $token = $user->createToken('app_digix')->accessToken;
                if ($codDevice !== null && $dispositivo) {
                    error_log($codDevice);
                    $userDispo = $this->ususarioDispositivoRepository->conectarUsurioDispositivo($user->id, $dispositivo->id);
                    if (!$userDispo) {
                        throw new \Exception('No se pudo conectar el usuario al dispositivo.');
                    }
                    $this->sillaRepository->cambiarEstadoSilla($dispositivo->id, Estado::OCUPADO->value);
                }
                error_log("llega despues de user_informacion");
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
                error_log("llega antes del return");

                //emitir evento logueado
                $mesa = $dispositivo->mesa;
                $dispositivos = $this->dispositivoRepository->listarPorAtributos(
                    [
                        ["mesa_id", "=", $mesa->id],
                        ["estado_dispositivo", "=", "ocupado"],
                    ]
                );
                $jugadores = array();
                foreach ($dispositivos as $dispositivo) {
                    $userDisp = $this->ususarioDispositivoRepository->obtenerPorAtributos([
                        ["dispositivo_id", "=", $dispositivo->id],
                        ["estado_conectado", "=", 1]
                    ]);
                    $saldo = $this->saldoRepository->obtenerPorAtributos([
                        ["user_id", "=", $userDisp->user_id],
                    ]);
                    $silla = $this->sillaRepository->obtenerPorAtributos([
                        ["dispositivo_id", "=", $dispositivo->id],
                        ["mesa_id", "=", $mesa->id]
                    ]);
                    $elemento = [
                        "id" => $userDisp->user->id,
                        "username" => $userDisp->user->username,
                        "avatar" => $userDisp->user->profile_photo_path,
                        "posicion_silla" => $silla->nro_silla,
                        "estado_jugador" => "logueado",
                        "saldo" => $saldo->saldo
                    ];
                    array_push($jugadores, $elemento);
                }

                $usuariosLogueados = [
                    "evento" => "usuario_logueado",
                    "mesa_id" => $mesa->id,
                    "estado_mesa" => $mesa->estado_mesa,
                    "jugadores_en_mesa" => $jugadores
                ];
                $this->partidaService->emitir_evento(
                    'channel-mesa-' . $mesa->id,
                    "usuario_logueado",
                    $usuariosLogueados,
                );


                DB::commit();
                return response()->json([
                    'status' => 'success',
                    'jugador' => $informacion,
                    'token' => $token,
                    'message' => 'Inicio de sesión exitoso- Bienvenido de nuevo, ' . $user->name . '!',
                ], 200);
            }
            error_log("no existe");


            DB::rollBack();
            return response()->json([
                'error' => "Credenciales inválidas"
            ], 401);
        } catch (\Throwable $th) {
            //throw $th;
            DB::rollBack();
            return response()->json([
                // 'msg'=>$th->getMessage(),
                'mensaje' => "Ha ocurrido un error inesperado"
            ], 500);
        }
    }
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        $user = User::create([
            'name' => $request->name,
            'username' => $request->username,
            'email' => $request->email,
            'password' => bcrypt($request->password),
        ]);

        $token = $user->createToken('app_digix')->accessToken;
        return response()->json([
            'user' => $user,
            'token' => $token,
            'message' => 'Registro exitoso. Bienvenido,' . $user->name . '!',
        ], 200);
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

                $this->mesaRepository->cambiarEstadoMesa($silla_mesa->mesa_id, Estado::DISPONIBLE->value);
                $this->partidaRepository->cambiarEstadoDePartida(
                    $partida->id,
                    Estado::CANCELADO->value,
                    Estado::CERRADO->value
                );
            }
            $request->user()->token()->revoke();
            error_log("exitoso jugador en partida");


            DB::commit();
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
}
