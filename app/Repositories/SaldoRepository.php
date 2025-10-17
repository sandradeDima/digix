<?php

namespace App\Repositories;

use App\Models\Bitacora;
use App\Models\Saldo;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class SaldoRepository extends BaseRepository
{
    public function __construct(Saldo $saldo)
    {
        parent::__construct($saldo);
    }

    public function allp()
    {
        return $this->model
            ->orderBy('created_at', 'asc')->with('user')
            ->paginate(10);
    }
    public function obtenerTodos()
    {
        return $this->model
            ->orderBy('created_at', 'asc')->with('user');
    }
    public function obtenerJugadores()
    {
        return  $this->model->active()
                ->whereHas('user', function ($q) {
                    $q->where('rol', 'jugador');
                })
                ->with('user')
                ->orderBy('created_at', 'asc');
    }
    public function all_sp()
    {
        return $this->model->active()
            ->orderBy('created_at', 'desc')
            ->get();
    }
    public function first_codigo($campo,$code)
    {
        return $this->model->where($campo,$code)->first();
    }

    public function allFiltro($filtro)
    {

        return $this->model->active()
            ->orderBy('created_at', 'desc')
            ->where('nombre', 'LIKE', "%$filtro%")
            ->paginate(10);
    }


    public function all()
    {
        return $this->model->active()
            ->orderBy('created_at', 'asc')
            ->get();
    }
    public function get_transaccioens_user()
    {
        return $this->model->active()->with('transacciones')
            ->orderBy('created_at', 'asc')
            ->get();
    }



    // api
    public function get_saldo_user($user_id){
        return $this->model
            ->where('user_id',$user_id)
            ->first();
    }
    public function descontarSaldoApuesta($userId, $valorApuesta){
        $msaldo = $this->get_saldo_user($userId);
        //$msaldo->saldo -= $valorApuesta;
        //$msaldo->update();
        $saldo= $msaldo->saldo - $valorApuesta;
        return $this->actualizar($msaldo,['saldo' => $saldo]);
        
    }
    public function verifySaldoAceptado($userId,$montoMinimo){
        $msaldo = $this->get_saldo_user($userId);
        if($msaldo->saldo > $montoMinimo){
            return true;
        }
        return false;
    }
    public function agregarSaldoApuestaPartida($userId, $valorBote){
        $msaldo = $this->get_saldo_user($userId);
        $msaldo->saldo += $valorBote;
        $msaldo->update();
    }
    public function saveBitacora($model,$motivo){
          try {

            $model["motivo"]=$motivo;
            $bitacora = new Bitacora();
            //$bitacora->objeto = explode("\\", get_class($this->model))[2];
            $bitacora->objeto = class_basename($this->model);
            $bitacora->accion = self::ACCION_GUARDAR;
            $bitacora->login = Auth::user()->name;
            $bitacora->datos = json_encode($model);
            $bitacora->save();
        } catch (Exception $exception) {
            Log::error($exception->getMessage());
        }
    }

    public function getSaldoActual(int $userId): float
    {
        return (float) $this->model->where('user_id', $userId)->sum('saldo');

    }


}
