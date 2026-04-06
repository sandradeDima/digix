<?php

namespace App\Services;

use App\Models\User;
use App\Models\Saldo;
use App\Models\Transaccion;
use App\Models\DetalleMotivo;
use Illuminate\Support\Facades\DB;
use App\Repositories\SaldoRepository;
use App\Repositories\UsuarioRepository;
use App\Repositories\TransaccionRepository;
use App\Repositories\DetalleMotivoRepository;
use App\Enums\Estado;

class SaldoService extends SaldoRepository
{
    public function __construct(protected
        Saldo $saldo, protected
        DetalleMotivoRepository $detalleMotivoRepository, protected
        TransaccionRepository $transaccionRepository, protected
        UsuarioRepository $usuarioRepository
        )
    {
        parent::__construct($saldo);
    }

    public function mostrar($usuarioId)
    {
        return User::where('id', $usuarioId)->withSum('saldo', 'saldo')
            ->with(['transacciones' => function ($query) {
            $query->orderBy('fecha_transaccion', 'desc');
        }])

            ->first();
    }
    


    public function guardar($usuarioId, $saldo)
    {
        try {
            DB::beginTransaction();

            $fndsaldo = $this->first_codigo('user_id', $usuarioId);
            if ($fndsaldo) {
                $item = Saldo::find($fndsaldo->id);
                $item->saldo = $item->saldo + $saldo;
                $item->fecha_actualizacion = $this->get_current_date();
                $item->user_id = $usuarioId;
                //$item->update();

                $this->save($item);
            }
            else {
                $item = new Saldo();
                $item->saldo = $saldo;
                $item->fecha_actualizacion = $this->get_current_date();
                $item->user_id = $usuarioId;
                //$item->save();
                $this->save($item);
            }

            $itemTransac = $this->transaccionRepository->registrar_transaccion_saldo(
                $saldo,
                Estado::INGRESO->value,
                $usuarioId
            );


            DB::commit();
        }
        catch (\Exception $e) {
            DB::rollback();
            throw new \Exception($e->getMessage(), (int) $e->getCode(), $e);
        }
    }
    public function ingresar($usuarioId, $saldo, $motivoId)
    {
        try {


            DB::beginTransaction();

            $fndsaldo = $this->first_codigo('user_id', $usuarioId);
            if ($fndsaldo) {
                $item = Saldo::find($fndsaldo->id);
                $item->saldo = $item->saldo + $saldo;
                $item->fecha_actualizacion = $this->get_current_date();
                $item->user_id = $usuarioId;
                //  $item->update();
                $this->save($item);
            }
            else {
                $item = new Saldo();
                $item->saldo = $saldo;
                $item->fecha_actualizacion = $this->get_current_date();
                $item->user_id = $usuarioId;

                $this->save($item);
            //$item->save();
            }


            $itemTransac = $this->transaccionRepository->registrar_transaccion_saldo(
                $saldo,
                Estado::INGRESO->value,
                $usuarioId
            );


            if ($motivoId !== null) {
                $this->detalleMotivoRepository->crear([
                    'saldo_id' => $item->id,
                    'motivo_id' => $motivoId,
                    'transaccion_id' => $itemTransac->id,
                ]);
            }


            DB::commit();
        }
        catch (\Exception $e) {
            DB::rollback();
            throw new \Exception($e->getMessage(), (int) $e->getCode(), $e);
        }
    }
    public function retirar($usuarioId, $motivoId, $saldo)
    {
        try {
            DB::beginTransaction();

            $fndsaldo = $this->first_codigo('user_id', $usuarioId);

            if ($fndsaldo) {
                $item = Saldo::find($fndsaldo->id);
                $saldo_op = $item->saldo - $saldo;

                if ($saldo_op >= 0) {
                    $item->saldo = $saldo_op;
                    $item->fecha_actualizacion = $this->get_current_date();
                    $item->user_id = $usuarioId;
                    $motivo = $this->first_key($motivoId);
                    $item->update();


                    $this->saveBitacora($item, $motivo);
                }
                else {

                    DB::rollback();
                    return to_route('saldo.listar', ['mensaje' => 'Saldo insuficiente para realizar el retiro.', 'status' => 'error']);
                }
            }

            $itemTransac = $this->transaccionRepository->registrar_transaccion_saldo(
                $saldo,
                Estado::RETIRO->value,
                $usuarioId
            );

            if (!is_null($motivoId)) {
                $this->detalleMotivoRepository->crear([
                    'saldo_id' => $item->id,
                    'motivo_id' => $motivoId,
                    'transaccion_id' => $itemTransac->id,
                ]);
            }



            DB::commit();
        }
        catch (\Exception $e) {

            DB::rollback();
            throw new \Exception($e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function eliminar($saldoId)
    {
        try {
            DB::beginTransaction();

            $item = $this->first_key($saldoId);
            $user = $this->usuarioRepository->first_key($item->user_id);
            if ($user) {
                $idsTransacciones = $user->transacciones->pluck('id')->unique();
            }
            if ($idsTransacciones->isNotEmpty()) {
                $this->transaccionRepository->eliminarArrayId($idsTransacciones->toArray());
            }


            $this->delete($item);

            DB::commit();

        }
        catch (\Exception $e) {
            DB::rollback();
            throw new \Exception($e->getMessage(), (int) $e->getCode(), $e);
        }

    }
}
