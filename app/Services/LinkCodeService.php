<?php

namespace App\Services;

use App\Models\Dispositivo;
use App\Utils\RespuestaHelper;
use App\Models\LinkCode;
use App\Repositories\DispositivoRepository;
use App\Repositories\LinkCodeRepository;
use App\Repositories\MesaRepository;
use App\Repositories\SillaRepository;
use Illuminate\Support\Carbon;

class LinkCodeService extends LinkCodeRepository
{
    public function __construct(
        protected  LinkCode $linkCode,
        protected DispositivoRepository $dispositivoRepository,
        protected MesaRepository $mesaRepository,
        protected SillaRepository $sillaRepository
    ) {
        parent::__construct($linkCode);
    }

    public function generarCodigoVinculacion($expiryMinutes = 60, $codigoDispositivo, $codigoMesa)
    {
        $code = str_pad(mt_rand(0, 999999), 6, '0', STR_PAD_LEFT);
        $date = Carbon::now('America/La_Paz');
        $linkCode = $this->model->create([
            'code' => $code,
            'expires_at' => $date->addMinutes($expiryMinutes),
            'code_device' => $codigoDispositivo,
            'code_table' => $codigoMesa,
            'status' => 'Generado'
        ]);
        $this->registrarBitacora($linkCode, self::ACCION_GUARDAR);
        return $code;
    }

    public function verificarCodigoVinculacion($codigoVinculacion)
    {
        $isValid = LinkCode::isValidCode($codigoVinculacion);

        if ($isValid) {
            return 'Codigo válido';
        } else {
            return  'Codigo incorrecto o ya ha expirado';
        }
    }
    public function  verificarVinculacionDispositivo($codigoVinculacion,$codigoDispositivo)
    {
        try {
            $code = $codigoVinculacion;
            $code_device = $codigoDispositivo;
            $isValid = LinkCode::isValidCode($code);
            // $link_code= LinkCode::getLinkCode($code);
            // return $link_code;


            $exist_device = Dispositivo::existDevice($code_device);
            $isVinculado = Dispositivo::isVinculado($code_device);
            $code_used = LinkCode::haSidoUsado($code);
            /*$inactivo_device= Dispositivo::isInactive($code_device);
            if($inactivo_device){
                return response()->json([
                    'status' => 'error',
                    'code'=>200,
                    'message' => 'Se denegó el acceso ya que el dispositivo se encuentra inactivo, debe informar al Administrador',
                    'data' => null
                ],200);
            }*/

            $device = null;
            if ($isValid) {
                if (!$code_used) {
                    $link_code = LinkCode::getLinkCode($code);

                    $table = $this->mesaRepository->first_codigo('codigo', $link_code->code_table);
                    $count_device = Dispositivo::active()->where('mesa_id', $table->id)->count();

                    $silla = $this->sillaRepository->get_silla_mesa($table->id);

                    if ($count_device < $table->max_jugadores) {

                        if (!$exist_device) {
                            $device = new Dispositivo();
                            $device->codigo_dispositivo = $code_device;
                            $device->nombre = 'TABLE' . '-' . $count_device + 1;
                            $device->mesa_id = $table->id;
                            $device->vinculado = true;
                            $device->save();

                            $link_code->code_device = $code_device;
                            $link_code->status = 'Utilizado';
                            $link_code->update();

                            $silla->dispositivo_id = $device->id;
                            $silla->update();
                        } else if (!$isVinculado) {
                            $device =  $this->dispositivoRepository->first_codigo('codigo_dispositivo', $code_device);
                            $device->codigo_dispositivo = $code_device;
                            $device->nombre = 'TABLE' . '-' . $count_device + 1;
                            $device->mesa_id = $table->id;
                            $device->vinculado = true;
                            $device->update();

                            $link_code->code_device = $code_device;
                            $link_code->status = 'Utilizado';
                            $link_code->update();

                            $silla->dispositivo_id = $device->id;
                            $silla->update();
                        } else {
                            return RespuestaHelper::message(
                                'error',
                                200,
                                'El dispositivo que ingresó ya se encuentra registrado.',
                                [
                                    'data' => null
                                ]
                            );
                        }
                    } else {
                        return RespuestaHelper::message(
                            'error',
                            200,
                            'Se denegó el registro ya que el máximo permitido es: ' . $table->max_jugadores . ' jugadores.',
                            [
                                'data' => null
                            ]
                        );
                    }
                } else {
                    return RespuestaHelper::message(
                        'error',
                        200,
                        'El código que ingresó ya fue utilizado.',
                        [
                            'data' => null
                        ]
                    );
                }

                return RespuestaHelper::message(
                    'success',
                    200,
                    'Código válido, registrado y vinculado correctamente!.',
                    [
                        'codigo_dispositivo' => $device->codigo_dispositivo,
                        'codigo_mesa' => $link_code->code_table
                    ]
                );
            } else {
                return RespuestaHelper::message(
                    'error',
                    200,
                    'Código incorrecto o ya ha expirado.',
                    [
                        'data' => null
                    ]
                );
            }
        } catch (\Throwable $th) {
            throw new \Exception($th->getMessage());
        }
    }

    public function obtenerMesaVinculado($codigoDispositivo)
    {
        try {
            $exist_device = Dispositivo::existDevice($codigoDispositivo);

            if ($exist_device) {
                $isVinculado = Dispositivo::isVinculado($codigoDispositivo);
                if ($isVinculado) {
                    $device =  $this->dispositivoRepository->get_dispositivo_mesa($codigoDispositivo);

                    return RespuestaHelper::message('success', 200, 'Dispositivo recuperado exitosamente!.', ['data' => $device]);
                }
            } else {
                return RespuestaHelper::message('error', 200, 'Dispositivo no encontrado.', ['data' => null]);
            }
        } catch (\Throwable $th) {
            throw new \Exception($th->getMessage());
        }
    }
    public function desvincularDispositivo($codigoDispositivo)
    {
        try {
            $exist_device = Dispositivo::existDevice($codigoDispositivo);

            if ($exist_device) {
                $isVinculado = Dispositivo::isVinculado($codigoDispositivo);
                if ($isVinculado) {
                    $item = $this->dispositivoRepository->first_codigo('codigo_dispositivo', $codigoDispositivo);
                    $item->vinculado = 0;
                    $item->mesa_id = NULL;
                    $item->update();

                    return RespuestaHelper::message('success', 200, 'Dispositivo desvinculado exitosamente!.', ['data' => $item->nombre]);
                }
            } else {
                return RespuestaHelper::message('error', 200, 'Dispositivo no encontrado.', ['data' => null]);
            }
        } catch (\Throwable $th) {
            throw new \Exception($th->getMessage());
        }
    }

    public function verificarCodigoDispositivo($codigoDispositivo)
    {
        $exist_device = Dispositivo::isVinculado($codigoDispositivo);
        if ($exist_device) {
            return RespuestaHelper::message('success', 200, 'Dispositivo recuperado exitosamente!.', ['data' => $exist_device]);
        }
        return RespuestaHelper::message('error', 200, 'Dispositivo no encontrado.', ['data' => null]);
    }
}
