<?php

namespace App\Http\Controllers\ApiClient;

use App\Models\Mesa;
use App\Models\Dispositivo;
use App\Models\LinkCode;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Repositories\MesaRepository;
use App\Repositories\DispositivoRepository;
use App\Repositories\SillaRepository;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;


class LinkCodeController extends Controller
{
    private $mesaRepository, $dispositivoRepository,$sillaRepository;
    public function __construct(MesaRepository $mesaRepository, DispositivoRepository $dispositivoRepository, SillaRepository $sillaRepository)
    {
        $this->mesaRepository = $mesaRepository;
        $this->dispositivoRepository= $dispositivoRepository;
        $this->sillaRepository= $sillaRepository;

    }

    public function  verify(Request $request)
    {
        try {
            error_log("llega al verify");
            $code = $request->input('code');
            $code_device = $request->input('code_device');
            $isValid = LinkCode::isValidCode($code);
            // $link_code= LinkCode::getLinkCode($code);
            // return $link_code;


            $exist_device= Dispositivo::existDevice($code_device);
            $isVinculado= Dispositivo::isVinculado($code_device);
            $code_used= LinkCode::haSidoUsado($code);
            /*$inactivo_device= Dispositivo::isInactive($code_device);
            if($inactivo_device){
                return response()->json([
                    'status' => 'error',
                    'code'=>200,
                    'message' => 'Se denegó el acceso ya que el dispositivo se encuentra inactivo, debe informar al Administrador',
                    'data' => null
                ],200);
            }*/
            $device=null;
            if($isValid) {
                error_log("is valid".$isValid);
                if(!$code_used){
                        $link_code= LinkCode::getLinkCode($code);

                        $table= $this->mesaRepository->first_codigo('codigo',$link_code->code_table);
                        $count_device = Dispositivo::active()->where('mesa_id',$table->id)->count();

                            $silla= $this->sillaRepository->get_silla_mesa($table->id);

                        if($count_device < $table->max_jugadores){

                            if(!$exist_device){
                                $device= new Dispositivo();
                                $device->codigo_dispositivo= $code_device;
                                $device->nombre= 'TABLE'.'-'.$count_device+1;
                                $device->mesa_id= $table->id;
                                $device->vinculado= true;
                                $device->save();

                                $link_code->code_device= $code_device;
                                $link_code->status= 'Utilizado';
                                $link_code->update();

                                $silla->dispositivo_id= $device->id;
                                $silla->update();

                            }else if(!$isVinculado){
                                $device=  $this->dispositivoRepository->first_codigo('codigo_dispositivo',$code_device);
                                $device->codigo_dispositivo= $code_device;
                                $device->nombre= 'TABLE'.'-'.$count_device+1;
                                $device->mesa_id= $table->id;
                                $device->vinculado= true;
                                $device->update();

                                $link_code->code_device= $code_device;
                                $link_code->status= 'Utilizado';
                                $link_code->update();

                                $silla->dispositivo_id= $device->id;
                                $silla->update();
                            }else{
                                return response()->json([
                                    'status' => 'error',
                                    'code'=>200,
                                    'message' => 'El dispositivo que ingresó ya se encuentra registrado.',
                                    'data' => null
                                ],200);
                            }
                        }else{
                            return response()->json([
                                'status' => 'error',
                                'code'=>200,
                                'message' => 'Se denegó el registro ya que el máximo permitido es: '.$table->max_jugadores .' jugadores',
                                'data' => null
                            ],200);
                        }

                }else{
                    return response()->json([
                        'status' => 'error',
                        'code'=>200,
                        'message' => 'El código que ingresó ya fue utilizado.',
                        'data' => null
                    ,200]);
                }

                // $informacion= [
                //     'codigo_dispositivo'=>$device->codigo_dispositivo,
                //     'nombre_dispositivo'=>$device->nombre,
                //     'codigo_mesa'=>$link_code->code_table
                // ];

                return response()->json([
                    'status' => 'success',
                    'code'=>200,
                    'message' => 'Código válido, registrado y vinculado correctamente!',
                    'codigo_dispositivo' => $device->codigo_dispositivo,
                    'codigo_mesa' => $link_code->code_table
                    ],200);

            } else {
                return response()->json([
                    'status' => 'error',
                    'code'=>200,
                    'message' => 'Código incorrecto o ya ha expirado',
                    'data' => null

                ],200);
            }


        } catch (\Throwable $th) {
            //throw $th;
            error_log($th);
            return response()->json([
                'status'=>'error',
                'code'=>500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }

    }

    public function get_mesa_vinculado(Request $request){
        try {
            $code_device = $request->input('codigo_dispositivo');
            $exist_device= Dispositivo::existDevice($code_device);

            if($exist_device){
                $isVinculado= Dispositivo::isVinculado($code_device);
                if($isVinculado){
                    $device=  $this->dispositivoRepository->get_dispositivo_mesa($code_device);
                    return response()->json([
                        'status' => 'success',
                        'code'=>200,
                        'message' => 'Dispositivo recuperado exitosamente!',
                        'data' => $device,
                    ], 200);
                }
            }else{
                return response()->json([
                    'status' => 'error',
                    'code'=>200,
                    'message' => 'Dispositivo no encontrado',
                    'data'=>null,
                ], 200);
            }


        } catch (ModelNotFoundException $e) {
            return response()->json([
                'status' => 'error',
                'code'=>200,
                'message' => 'Recurso no encontrado',
                'errors' => null
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'code'=>500,
                'message' => 'An error occurred',
                'errors' => $e->getMessage()
            ], 500);
        }


    }
    public function desvincular_dispositivo(Request $request){
        try {
            $code_device = $request->input('codigo_dispositivo');
            $exist_device= Dispositivo::existDevice($code_device);

            if($exist_device){
                $isVinculado= Dispositivo::isVinculado($code_device);
                if($isVinculado){
                    $item= $this->dispositivoRepository->first_codigo('codigo_dispositivo',$code_device);
                    $item->vinculado = 0;
                    $item->mesa_id = NULL;
                    $item->update();

                    return response()->json([
                        'status' => 'success',
                        'code'=>200,
                        'message' => 'Dispositivo desvinculado exitosamente!',
                        'data' => $item->nombre,
                    ], 200);
                }
            }else{
                return response()->json([
                    'status' => 'error',
                    'code'=>200,
                    'message' => 'Dispositivo no encontrado',
                    'data'=>null,
                ], 200);
            }


        } catch (ModelNotFoundException $e) {
            return response()->json([
                'status' => 'error',
                'code'=>404,
                'message' => 'Recurso no encontrado',
                'errors' => null
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'code'=>500,
                'message' => 'An error occurred',
                'errors' => $e->getMessage()
            ], 500);
        } catch (\Throwable $th) {
            //throw $th;
            return response()->json([
                'estatus'=>'error',
                'code'=>500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }


    }

    public function verify_is_vinculado(Request $request){
        $codigo_dispositivo = $request->input('codigo_dispositivo');
        $exist_device= Dispositivo::isVinculado($codigo_dispositivo);
        if($exist_device){
            return response()->json([
                'status' => 'success',
                'code'=>'200',
                'message' => 'Dispositivo recuperado exitosamente!',
                'data' => $exist_device,
            ]);
        }
        return response()->json([
            'status' => 'error',
            'code'=>'200',
            'message' => 'Dispositivo no encontrado',
            'data'=>null,
        ]);
    }

}
