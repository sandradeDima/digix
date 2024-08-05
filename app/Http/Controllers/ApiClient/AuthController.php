<?php

namespace App\Http\Controllers\ApiClient;
use App\Models\User;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Passport\Token;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:api', ['except' => ['login','register']]);
    }
    public function login(Request $request)
    {
        $user=User::where('username','=',$request->usuario)->first();
        if(!is_null($user) && Hash::check($request->password, $user->password) && $user->estado=="activo"){

            Token::where('user_id', $user->id)
                ->update(['revoked' => true]);
            $token = $user->createToken('app_digix')->accessToken;

            return response()->json([
                'user'=>$user,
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
        $request->user()->token()->revoke();
        return response()->json([
            'message' => 'Cierre de sesión exitoso. ¡Hasta pronto, ' . $request->user()->name . '!'
        ]);
    }
    public function verificarToken(){
        return response()->json([
            "user"=> auth("api")->user(),
            "message"=>"afirmativo"
        ],200);
    }

}
