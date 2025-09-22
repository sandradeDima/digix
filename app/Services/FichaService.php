<?php

namespace App\Services;

use App\Utils\RespuestaHelper;
use App\Models\Ficha;
use App\Repositories\DispositivoRepository;
use App\Repositories\FichaRepository;
use App\Repositories\PartidaRepository;
use App\Repositories\SaldoRepository;
use App\Repositories\TransaccionRepository;
use Illuminate\Support\Facades\DB;

class FichaService extends FichaRepository
{
    public function __construct(
        protected  Ficha $ficha,
        protected TransaccionRepository $transaccionRepository,
        protected SaldoRepository $saldoRepository,
        protected PartidaRepository $partidaRepository,

    ) {
        parent::__construct($ficha);
    }

    public function obtenerSaldo()
    {
        try {
            $user_id = auth()->user()->id;
            if ($user_id) {
                $saldo = $this->saldoRepository->get_saldo_user($user_id);
                return RespuestaHelper::message('success', 200, 'Dato recuperado exitosamente!', ['data' => $saldo]);
            }
        } catch (\Throwable $th) {
            throw new \Exception($th->getMessage());
        }
    }

    public function obtenerFichas()
    {
        try {
            $user_id = auth()->user()->id;
            if ($user_id) {
                $fichas = $this->get_ficha_user($user_id);
                return RespuestaHelper::message('success', 200, 'Dato recuperado exitosamente!', ['data' => $fichas]);
            }
        } catch (\Throwable $th) {
            throw new \Exception($th->getMessage());
        }
    }
    public function crearFicha($valorFicha)
    {
        try {

            $user_id = auth()->user()->id;
            $valor_ficha = $valorFicha;
            if ($valor_ficha % 5 !== 0) {
                return RespuestaHelper::message('error', 200, 'La apuesta debe ser un múltiplo de 5.', ['data' => null]);
            }

            // return 'valido';
            if ($user_id) {
                $saldo = $this->saldoRepository->get_saldo_user($user_id);
                if ($saldo) {
                    if ($valor_ficha <= $saldo->saldo) {
                        $model = new Ficha();
                        $model->valor = $valor_ficha;
                        $model->user_id = $user_id;
                        $model->save();

                        $saldo->saldo -= $valor_ficha;
                        $saldo->update();

                        $resp =  $this->transaccionRepository->registrar_transaccion($valor_ficha, 'salida', $user_id);
                        if ($resp) {
                            return RespuestaHelper::message('success', 200, 'Dato registrado exitosamente!', ['data' => $model]);
                        } else {
                            return RespuestaHelper::message('error', 500, $resp->message, ['data' => null]);
                        }
                    } else {
                        return RespuestaHelper::message('error', 403, 'Se denegó el registro porque no cuenta con saldo suficiente.', ['data' => null]);
                    }
                } else {
                    return RespuestaHelper::message('error', 403, 'Se denegó el registro porque no cuenta con saldo.', ['data' => null]);
                }
            }
        } catch (\Throwable $th) {
            throw new \Exception($th->getMessage());
        }
    }
    public function obtenerGanador($partidaId)
    {
        return RespuestaHelper::message(['data' => $this->partidaRepository->get_ganador($partidaId)]);
    }
    public function actualizarBote($rondaId)
    {
        try {
            DB::beginTransaction();
            $this->partidaRepository->actualizar_bote($rondaId);
            DB::commit();
            return RespuestaHelper::message(['data' => null]);
        } catch (\Throwable $th) {
            DB::rollback();
            throw new \Exception($th->getMessage());
        }
    }
}
