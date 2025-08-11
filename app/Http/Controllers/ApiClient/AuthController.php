<?php

namespace App\Http\Controllers\ApiClient;
use App\Models\User;
use App\Models\Mesa;
use App\Models\Dispositivo;
use App\Models\Silla;
use App\Models\UserDispositivo;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Passport\Token;
use Illuminate\Support\Facades\Validator;
use App\Repositories\PartidaRepository;
use App\Repositories\JugadoresPartidaRepository;
use App\Repositories\SillaRepository;
use App\Repositories\UsuarioDispositivoRepository;
use App\Enums\Estado;



class AuthController extends Controller
{
    private $jugadoresPartidaRepository,$partidaRepository,$sillaRepository, $usuarioDispositivoRepo;
    public function __construct(PartidaRepository $partidaRepository,
        JugadoresPartidaRepository $jugadoresPartidaRepository,
        SillaRepository $sillaRepository,
        UsuarioDispositivoRepository $ususarioDispositivoRepository
        )
    {
        $this->middleware('auth:api', ['except' => ['login','register']]);
        $this->jugadoresPartidaRepository= $jugadoresPartidaRepository;
        $this->partidaRepository= $partidaRepository;
        $this->sillaRepository= $sillaRepository;
        $this->usuarioDispositivoRepo= $ususarioDispositivoRepository;
    }
    public function login(Request $request)
    {
        try {
            DB::beginTransaction();

             error_log("login");
            $user=User::where('username','=',$request->usuario)->first();
            error_log($user);
            $codDevice=null;
            $codigo_dispositivo= $request->codigo_dispositivo;
            if(!$codigo_dispositivo){
                return response()->json([
                    'status' => 'error',
                    'code'=>200,
                    'message' => 'El código dispositivo es requerido.',
                    'data' => null
                ],200);
            }
            $codDevice= $request->codigo_dispositivo;
            error_log($codDevice);
            $device= Dispositivo::findDevice($codDevice);
            if(is_null($device)){
                error_log("no existe");
                return response()->json([
                    'status' => 'error',
                    'code'=>200,
                    'message' => 'El código dispositivo no coincide con ningun registro',
                    'data' => null
                ],200);
            }
            

            if(!is_null($user) && Hash::check($request->password, $user->password) && $user->estado=="activo"){
                error_log("Entra al login despues de password");
                Token::where('user_id', $user->id)
                    ->update(['revoked' => true]);
                error_log("llega antes de token");
                $token = $user->createToken('app_digix')->accessToken;
                if(!is_null($codDevice) && $device){
                    error_log($codDevice);
                    // UserDispositivo::conectedUserDispositivo($user->id,$device->id);
                    // Silla::ocuparSilla($device->id);
                    $userDispo= $this->usuarioDispositivoRepo->conectarUsurioDispositivo($user->id,$device->id);
                    if(!$userDispo) {
                        throw new \Exception('No se pudo conectar el usuario al dispositivo.');
                    }
                    $this->sillaRepository->cambiarEstadoSilla($device->id, Estado::OCUPADO->value);
                    
                }
                error_log("llega despues de user_informacion");
                $user_informacion= User::where('id',$user->id)
                    ->select('id','name','username','email','profile_photo_path')
                    ->withSum('saldo as saldo','saldo')->first();
                $saldo = $user_informacion->saldo ?? 0;
                $informacion = [
                    'id' => $user_informacion->id,
                    'name' => $user_informacion->name,
                    'username' => $user_informacion->username,
                    'email'=>$user_informacion->email,
                    'saldo' => $saldo,
                    'profile_photo_path'=>$user_informacion->profile_photo_path,

                ];
                error_log("llega antes del return");
                DB::commit();
                return response()->json([
                    'status'=>'success',
                    'jugador'=>$informacion,
                    'token'=>$token,
                    'message'=>'Inicio de sesión exitoso- Bienvenido de nuevo, ' . $user->name . '!',
                ], 200);
            }
            error_log("no existe");


            DB::rollBack();
            return response()->json([
                'error'=>"Credenciales inválidas"
            ], 401);
                
        } catch (\Throwable $th) {
            //throw $th;
            DB::rollBack();
            return response()->json([
                // 'msg'=>$th->getMessage(),
                'mensaje'=>"Ha ocurrido un error inesperado"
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
            'user'=>$user,
            'token' => $token,
            'message'=>'Registro exitoso. Bienvenido,'. $user->name . '!',
        ], 200);
    }


    public function logout(Request $request)
    {
        try {
            DB::beginTransaction();
            error_log("logout");
            $userId = $request->user()->id;

            //user nuevo no existe partida , crea la partida
            // $userDevice= UserDispositivo::getConexionActivoUser($userId);
            $userDevice = $this->usuarioDispositivoRepo->getUsuarioConectado($userId);
            if(is_null($userDevice)){
                error_log("no existe");
                return response()->json([
                    'status' => 'error',
                    'code'=>200,
                    'message' => 'Ups..! error inesperado de sesión',
                    'data' => null
                ],200);
            }

            $device= Dispositivo::findDeviceId($userDevice->dispositivo_id);
            $silla_mesa = $this->sillaRepository->first_silla_dispositivo($device->id);
            $partida= $this->partidaRepository->first_partida($silla_mesa->mesa_id);

            $user_partida=null;
            if($partida){
                $user_partida = $this->jugadoresPartidaRepository->first_user_retirada_del_juego($partida->id,$userId);
            }

            //jugador que no se unió a ninguna partida
            if(is_null($user_partida)){
                // UserDispositivo::disconectedUserDispositivo($userDevice->id);
                // Silla::desocuparSilla($device->id);
                $this->usuarioDispositivoRepo->desconectarUsurioDispositivo($userId,$userDevice->id);
                $this->sillaRepository->cambiarEstadoSilla($device->id, Estado::DISPONIBLE->value);
                $request->user()->token()->revoke();
                error_log("exitoso");
                DB::commit();
                return response()->json([
                    'status' => 'success',
                    'code'=>200,
                    'message' => 'Cierre de sesión exitoso. ¡Hasta pronto, ' . $request->user()->name . '!',
                    'data' => null
                ]);
            }
            //jugador que esta en una partida
            $user_partida->user_retirado= 'si';
            $user_partida->update();
            $cant_jugadores = $this->jugadoresPartidaRepository->count_jugadores_partida($partida->id);
            //UserDispositivo::disconectedUserDispositivo($userDevice->id);
            // Silla::desocuparSilla($device->id);
            $this->usuarioDispositivoRepo->desconectarUsurioDispositivo($userId,$userDevice->id);
            $this->sillaRepository->cambiarEstadoSilla($device->id, Estado::DISPONIBLE->value);
            
            if($cant_jugadores==0){
                $mesa= Mesa::find($silla_mesa->mesa_id);
                $mesa->estado_mesa= 'disponible';
                $mesa->update();

                $partida->estado_partida='cancelado';
                $partida->update();
            }
            $request->user()->token()->revoke();
            error_log("exitoso jugador en partida");


            DB::commit();
            return response()->json([
                'status' => 'success',
                'code'=>200,
                'message' => 'Cierre de sesión exitoso. ¡Hasta pronto, ' . $request->user()->name . '!',
                'data' => null
            ]);


        } catch (\Throwable $th) {
            error_log($th);
            DB::rollBack();
            //throw $th;
            return response()->json([
                'status'=>'error',
                'code'=>500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage(),
                'data' => null
            ], 500);
        }

    }
    public function verificarToken(){
        return response()->json([
            "user"=> auth("api")->user(),
            "message"=>"afirmativo"
        ],200);
    }

}
