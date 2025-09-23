<?php

namespace App\Services;

use App\Models\DetalleMotivo;
use App\Models\Saldo;
use App\Models\Transaccion;
use App\Models\User;
use App\Repositories\DetalleMotivoRepository;
use App\Repositories\SaldoRepository;
use Illuminate\Support\Facades\DB;

class SaldoService extends SaldoRepository
{
    public function __construct(
        protected  Saldo $saldo, protected DetalleMotivoRepository $detalleMotivoRepository
    ) {
        parent::__construct($saldo);
    }

    public function mostrar($usuarioId)
    {
        return  User::where('id', $usuarioId)->withSum('saldo', 'saldo')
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
                $item =  Saldo::find($fndsaldo->id);
                $item->saldo = $item->saldo + $saldo;
                $item->fecha_actualizacion = $this->get_current_date();
                $item->user_id = $usuarioId;
                //$item->update();

                $this->save($item);
            } else {
                $item = new Saldo();
                $item->saldo =  $saldo;
                $item->fecha_actualizacion = $this->get_current_date();
                $item->user_id =  $usuarioId;
                //$item->save();
                $this->save($item);
            }

            $itemTransac = new Transaccion();
            $itemTransac->monto = $saldo;
            $itemTransac->tipo_transaccion = 'ingreso';
            $itemTransac->fecha_transaccion = $item->fecha_actualizacion;
            $itemTransac->user_id = $usuarioId;
            //$itemTransac->save();
            $this->save($itemTransac);


            DB::commit();
        } catch (\Exception $e) {
            DB::rollback();
            throw new \Exception($e->getMessage(), $e->getCode());
        }
    }
    public function ingresar($usuarioId, $saldo,$motivoId)
    {
        try {

          
            DB::beginTransaction();

            $fndsaldo = $this->first_codigo('user_id', $usuarioId);
            if ($fndsaldo) {
                $item =  Saldo::find($fndsaldo->id);
                $item->saldo = $item->saldo + $saldo;
                $item->fecha_actualizacion = $this->get_current_date();
                $item->user_id = $usuarioId;
                //  $item->update();
                $this->save($item);
            } else {
                $item = new Saldo();
                $item->saldo = $saldo;
                $item->fecha_actualizacion = $this->get_current_date();
                $item->user_id = $usuarioId;

                $this->save($item);
                //$item->save();
            }

              if(!is_null($motivoId)){
                  $this->detalleMotivoRepository->crear([
                    'saldos_id'  => $item->id,
                    'motivo_id' => $motivoId,
                ]);
              }
            

            $itemTransac = new Transaccion();
            $itemTransac->monto = $saldo;
            $itemTransac->tipo_transaccion = 'ingreso';
            $itemTransac->fecha_transaccion = $item->fecha_actualizacion;
            $itemTransac->user_id = $usuarioId;
            $itemTransac->save();

            DB::commit();
        } catch (\Exception $e) {
            DB::rollback();
            throw new \Exception($e->getMessage(), $e->getCode());
        }
    }
    public function retirar($usuarioId, $motivoId, $saldo)
    {
        try {
            DB::beginTransaction();

            $fndsaldo = $this->first_codigo('user_id', $usuarioId);

            if ($fndsaldo) {
                $item =  Saldo::find($fndsaldo->id);
                $saldo_op = $item->saldo - $saldo;

                if ($saldo_op >= 0) {
                    $item->saldo = $saldo_op;
                    $item->fecha_actualizacion = $this->get_current_date();
                    $item->user_id = $usuarioId;
                    $motivo = $this->first_key($motivoId);
                    //  return $motivo;
                    //$item->motivo_retiro="listado retiro";
                    $item->update();

                  
                  $this->detalleMotivoRepository->crear([
                    'saldos_id'  => $item->id,
                    'motivo_id' => $motivoId,

               
                ]);
                

                    $this->saveBitacora($item, $motivo);
                } else {

                    DB::rollback();
                    return to_route('saldo.listar', ['mensaje' => 'Saldo insuficiente para realizar el retiro.', 'status' => 'error']);
                }
            }
            $itemTransac = new Transaccion();
            $itemTransac->monto = $saldo;
            $itemTransac->tipo_transaccion = 'retiro';
            $itemTransac->fecha_transaccion = $item->fecha_actualizacion;
            $itemTransac->user_id = $usuarioId;
            $itemTransac->save();


            DB::commit();
        } catch (\Exception $e) {
    
            DB::rollback();
            throw new \Exception($e->getMessage(), $e->getCode());
        }
    }

    public function eliminar($saldoId)
    {
        $item = $this->first_key($saldoId);
        $this->delete($item);
    }
}
