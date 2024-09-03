<?php

namespace App\Http\Controllers\ApiClient;
use App\Models\User;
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


class AuthController extends Controller
{
    private $jugadoresPartidaRepository,$partidaRepository; 
    public function __construct(PartidaRepository $partidaRepository,JugadoresPartidaRepository $jugadoresPartidaRepository)
    {
        $this->middleware('auth:api', ['except' => ['login','register']]);
        $this->jugadoresPartidaRepository= $jugadoresPartidaRepository;
        $this->partidaRepository= $partidaRepository;

    }
    public function login(Request $request)
    {
        $user=User::where('username','=',$request->usuario)->first();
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
        $device= Dispositivo::findDevice($codDevice);
        if($device){
        }else{
            return response()->json([
                'status' => 'error',
                'code'=>404,
                'message' => 'El código dispositivo no coincide con ningun registro',
                'data' => null
            ],404);
        }
        
        if(!is_null($user) && Hash::check($request->password, $user->password) && $user->estado=="activo"){

            Token::where('user_id', $user->id)
                ->update(['revoked' => true]);
            $token = $user->createToken('app_digix')->accessToken;

            if(!is_null($codDevice) && $device){
                UserDispositivo::conectedUserDispositivo($user->id,$device->id);
                Silla::ocuparSilla($device->id);
            }
            $user_informacion= User::where('id',$user->id)->select('id','name','username','email','profile_photo_path')->withSum('saldo as saldo','saldo')->first();
           
            $saldo = $user_informacion->saldo ?? 0;
            $informacion = [
                'id' => $user_informacion->id,
                'name' => $user_informacion->name,
                'username' => $user_informacion->username,
                'email'=>$user_informacion->email,
                'saldo' => $saldo,
                'profile_photo_path'=>$user_informacion->profile_photo_path,
                
            ];

            return response()->json([
                'status'=>'success',
                'jugador'=>$informacion,
                'token'=>$token,
                'message'=>'Inicio de sesión exitoso- Bienvenido de nuevo, ' . $user->name . '!',
            ], 200);
        }

        return response()->json([
            'error'=>"Credenciales inválidas"
        ], 401);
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
            $codDevice=null;
            if($request->codigo_dispositivo){
                $codDevice= $request->codigo_dispositivo;
                $device= Dispositivo::findDevice($codDevice);
                if($device){
                    $itemConected= UserDispositivo::isConectedUser($request->user()->id,$device->id);
                    if($itemConected){
                        UserDispositivo::disconectedUserDispositivo($itemConected->id);
                        Silla::desocuparSilla($device->id);

                        //retirar de la partida
                        //verificar si el user esta en una partida activa

                        //$user_partida= $this->jugadoresPartidaRepository->user_retirada_del_juego($patida_id,$request->user()->id);


                        $request->user()->token()->revoke();
                        return response()->json([
                            'status' => 'success',
                            'code'=>200,
                            'message' => 'Cierre de sesión exitoso. ¡Hasta pronto, ' . $request->user()->name . '!',
                            'data' => null
                        ]);
                    }else{
                        return response()->json([
                            'status' => 'error',
                            'code'=>409,
                            'message' => 'Ups error inesperado de sesión',
                            'data' => null
                        ],409); 
                    }
                }else{
                    return response()->json([
                        'status' => 'error',
                        'code'=>404,
                        'message' => 'El código dispositivo no coincide con el registro',
                        'data' => null
                    ],404);
                }
            }else{
                $request->user()->token()->revoke();
                return response()->json([
                    'status' => 'success',
                    'code'=>200,
                    'message' => 'Cierre de sesión exitoso. ¡Hasta pronto, ' . $request->user()->name . '!',
                    'data' => null
                ]);
            }
           
        } catch (\Throwable $th) {
            //throw $th;
            return response()->json([
                'status'=>'error',
                'code'=>500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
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
